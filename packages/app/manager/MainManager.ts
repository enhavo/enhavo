import {MenuManager} from '@enhavo/app/menu/MenuManager';
import {Branding} from '@enhavo/app/model/Branding';
import {ToolbarWidgetManager} from "@enhavo/app/toolbar/ToolbarWidgetManager";
import {ToolbarWidgetInterface} from "@enhavo/app/toolbar/ToolbarWidgetInterface";
import {Router} from "@enhavo/framework/routing/Router";
import {FlashMessenger} from "@enhavo/app/flash-message/FlashMessenger";
import {UiManager} from "@enhavo/app/ui/UiManager";

export class MainManager
{
    public loading: boolean = true;
    public branding: Branding;
    public primaryToolbarWidgets: ToolbarWidgetInterface[];
    public secondaryToolbarWidgets: ToolbarWidgetInterface[];

    constructor(
        private menuManager: MenuManager,
        private widgetManager: ToolbarWidgetManager,
        private router: Router,
        private flashMessenger: FlashMessenger,
        private uiManager: UiManager,
    ) {
    };

    async load()
    {
        this.flashMessenger.subscribe();

        let url = this.router.generate('enhavo_app_admin_api_main');

        const response = await fetch(url);

        if (!response.ok) {
            this.uiManager.alert({
                message: 'Error Loading'
            });
            return;
        }

        const data = await response.json();

        this.primaryToolbarWidgets = this.widgetManager.createToolbarWidgets(data['toolbarWidgetsPrimary']);
        this.secondaryToolbarWidgets = this.widgetManager.createToolbarWidgets(data['toolbarWidgetsSecondary']);
        this.branding = data['branding'];

        let menuItems = this.menuManager.createMenuItems(data['menu']);
        this.menuManager.setMenuItems(menuItems);

        this.loading = false;
    }
}
