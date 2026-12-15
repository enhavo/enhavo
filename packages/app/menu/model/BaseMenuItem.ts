import {unref} from "vue";
import {AbstractMenuItem} from "@enhavo/app/menu/model/AbstractMenuItem";
import {VueRouterFactory} from "@enhavo/framework/vue/VueRouterFactory";

export class BaseMenuItem extends AbstractMenuItem
{
    public url: string;
    public clickable: boolean = true;

    constructor(
        private vueRouterFactory: VueRouterFactory,
    ) {
        super();
    }

    async open(): Promise<void>
    {
        await this.vueRouterFactory.getRouter().push(this.url);
    }

    isActive(): boolean
    {
        const router = this.vueRouterFactory.getRouter();
        if (!router) {
            return false;
        }
        // currentRoute is a ref, but it is already unwrapped when the item sits in a reactive proxy
        return unref(router.currentRoute)?.path === this.url;
    }

    getMainUrl(): string
    {
        return this.url;
    }
}
