import container from "../container.di.yaml";
import {Kernel} from "@enhavo/app/kernel/Kernel";
import "@enhavo/ui/styles.scss"
import "../styles/styles.scss"

let kernel = new Kernel(container);
kernel.boot();
