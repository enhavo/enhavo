import Anthropic from '@anthropic-ai/sdk';
import {loadEnv} from 'vite';
import {buildComposeChatParams, buildComposeParams, composeModels, parseComposeAnswer} from '../../../packages/ui/block-list/compose.ts';

const maxBody = 40 * 1024 * 1024;

/**
 * Dev server endpoint for <e-block-compose>: keeps the API keys on the server.
 * Read from the env files of the playground or the shell:
 * - Claude: ANTHROPIC_API_KEY, otherwise the profile of `ant auth login`
 * - WAI: DEEPSEEK_URL (base URL or full chat completions URL), DEEPSEEK_API_KEY,
 *   optional DEEPSEEK_MODEL (default: the first DeepSeek model the endpoint lists)
 */
export default function blockCompose({path = '/api/block-compose'} = {}) {
    return {
        name: 'enhavo-block-compose',
        apply: 'serve',
        configureServer(server) {
            const env = loadEnv(server.config.mode, server.config.envDir ?? server.config.root, ['ANTHROPIC_', 'DEEPSEEK_']);
            let client = null;

            server.middlewares.use(path, async (req, res) => {
                if (req.method !== 'POST') {
                    return send(res, 405, {error: 'POST only'});
                }

                let body;
                try {
                    body = JSON.parse(await readBody(req));
                } catch (error) {
                    return send(res, 400, {error: error.message || 'Invalid JSON'});
                }

                const request = {
                    text: typeof body.text === 'string' ? body.text : '',
                    prompt: typeof body.prompt === 'string' ? body.prompt : '',
                    allowRewrite: body.allowRewrite === true,
                    model: body.model,
                    blockTypes: Array.isArray(body.blockTypes) ? body.blockTypes : [],
                    rootTypes: Array.isArray(body.rootTypes) ? body.rootTypes : [],
                    images: Array.isArray(body.images) ? body.images.filter((image) => typeof image?.data === 'string') : [],
                };

                const model = composeModels.find((option) => option.value === request.model);
                if (!model) {
                    return send(res, 400, {error: `Unknown model ${request.model}`});
                }
                if (!request.blockTypes.length) {
                    return send(res, 400, {error: 'Block types are missing'});
                }
                if (!request.text.trim() && !request.images.length) {
                    return send(res, 400, {error: 'Text or pictures are missing'});
                }

                if (model.provider === 'openai') {
                    return composeWithChat(request, env, res, server);
                }

                try {
                    client ??= new Anthropic(env.ANTHROPIC_API_KEY ? {apiKey: env.ANTHROPIC_API_KEY} : {});
                    const stream = client.beta.messages.stream({
                        ...buildComposeParams(request),
                        // On a refusal the API answers with another model instead
                        betas: ['server-side-fallback-2026-07-01'],
                        fallbacks: 'default',
                    });
                    res.on('close', () => !res.writableEnded && stream.abort());

                    const message = await stream.finalMessage();

                    if (message.stop_reason === 'refusal') {
                        return send(res, 422, {error: 'Claude declined to arrange this content.' + (message.stop_details?.explanation ? ' ' + message.stop_details.explanation : '')});
                    }
                    if (message.stop_reason === 'max_tokens') {
                        return send(res, 422, {error: 'The answer was cut off, the content is too long for one request.'});
                    }
                    const text = message.content.find((block) => block.type === 'text')?.text;
                    if (!text) {
                        return send(res, 502, {error: 'The AI returned no blocks.'});
                    }
                    send(res, 200, {result: JSON.parse(text), model: message.model});
                } catch (error) {
                    if (res.writableEnded || res.destroyed) {
                        return;
                    }
                    if (error instanceof Anthropic.AuthenticationError || error?.message?.includes('Could not resolve authentication')) {
                        return send(res, 401, {error: 'No valid credentials for the Claude API: set ANTHROPIC_API_KEY for the playground or run `ant auth login`, then restart the dev server.'});
                    }
                    if (error instanceof Anthropic.RateLimitError) {
                        return send(res, 429, {error: 'Rate limit reached, try again in a moment.'});
                    }
                    if (error instanceof Anthropic.APIError) {
                        return send(res, error.status ?? 502, {error: error.message});
                    }
                    server.config.logger.error(error?.stack ?? String(error));
                    send(res, 500, {error: error?.message ?? 'Unknown error'});
                }
            });
        },
    };
}

/** WAI: an OpenAI compatible chat completions API, e.g. DeepSeek */
async function composeWithChat(request, env, res, server) {
    if (!env.DEEPSEEK_URL || !env.DEEPSEEK_API_KEY) {
        return send(res, 401, {error: 'WAI is not configured: set DEEPSEEK_URL and DEEPSEEK_API_KEY for the playground, then restart the dev server.'});
    }

    const base = env.DEEPSEEK_URL.replace(/\/+$/, '').replace(/\/chat\/completions$/, '');
    const headers = {'Content-Type': 'application/json', 'Authorization': `Bearer ${env.DEEPSEEK_API_KEY}`};
    const controller = new AbortController();
    res.on('close', () => !res.writableEnded && controller.abort());

    try {
        const model = env.DEEPSEEK_MODEL || await chatModel(base, headers);
        const response = await fetch(`${base}/chat/completions`, {
            method: 'POST',
            headers,
            body: JSON.stringify(buildComposeChatParams(request, model)),
            signal: controller.signal,
        });
        const body = await response.json().catch(() => null);
        if (!response.ok) {
            return send(res, response.status, {error: `WAI: ${body?.error?.message ?? `${response.status} ${response.statusText}`}`});
        }

        const choice = body?.choices?.[0];
        if (choice?.finish_reason === 'length') {
            return send(res, 422, {error: 'The answer was cut off, the content is too long for one request.'});
        }
        const text = choice?.message?.content;
        if (!text) {
            return send(res, 502, {error: 'The AI returned no blocks.'});
        }
        send(res, 200, {result: parseComposeAnswer(text), model: body.model ?? 'wai'});
    } catch (error) {
        if (res.writableEnded || res.destroyed || error?.name === 'AbortError') {
            return;
        }
        server.config.logger.error(error?.stack ?? String(error));
        send(res, 502, {error: `WAI: ${error?.message ?? 'Unknown error'}`});
    }
}

let discoveredModel = null;

/** The first DeepSeek model of the endpoint, otherwise its first model */
async function chatModel(base, headers) {
    if (discoveredModel) {
        return discoveredModel;
    }
    const response = await fetch(`${base}/models`, {headers});
    const body = await response.json().catch(() => null);
    const ids = Array.isArray(body?.data) ? body.data.map((model) => model?.id).filter(Boolean) : [];
    if (!response.ok || !ids.length) {
        throw new Error(`No model found at ${base}/models, set DEEPSEEK_MODEL`);
    }
    discoveredModel = ids.find((id) => /deepseek/i.test(id)) ?? ids[0];
    return discoveredModel;
}

function readBody(req) {
    return new Promise((resolve, reject) => {
        const chunks = [];
        let size = 0;
        req.on('data', (chunk) => {
            size += chunk.length;
            if (size > maxBody) {
                reject(new Error('Request too large, use fewer or smaller pictures'));
                req.destroy();
                return;
            }
            chunks.push(chunk);
        });
        req.on('end', () => resolve(Buffer.concat(chunks).toString('utf8')));
        req.on('error', reject);
    });
}

function send(res, status, body) {
    res.statusCode = status;
    res.setHeader('Content-Type', 'application/json');
    res.end(JSON.stringify(body));
}
