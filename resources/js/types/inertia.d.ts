import '@inertiajs/core';

declare module '@inertiajs/core' {
    interface InertiaConfig {
        sharedPageProps: {
            user: Vevey.PanelAdmin.Shared.Data.PanelUserData | null;
            navigation: App.Data.Navigation.NavigationGroupData[];
            bell: Vevey.PanelAdmin.Features.Bell.Data.BellData | null;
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
