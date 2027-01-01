import '@inertiajs/core';

declare module '@inertiajs/core' {
    interface InertiaConfig {
        sharedPageProps: {
            /** Of the staff panel. */
            user: Vevey.PanelAdmin.Shared.Data.PanelUserData | null;
            navigation: App.Data.Navigation.NavigationGroupData[];
            bell: Vevey.PanelAdmin.Features.Bell.Data.BellData | null;
            /** Of the store. */
            store: Vevey.PanelSite.Shared.Data.StoreData;
        };
        flashDataType: {
            toast?: {
                tone: App.Enums.Tone;
                title: string;
                description: string | null;
                href: string | null;
                linkLabel: string | null;
            };
        };
    }
}
