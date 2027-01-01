declare namespace App {
namespace Data {
namespace Navigation {
export type NavigationGroupData = {
label: string | null,
items: App.Data.Navigation.NavigationItemData[],
};
export type NavigationItemData = {
label: string,
icon: string,
href: string,
isCurrent: boolean,
};
}
namespace Support {
export type OptionData = {
value: string,
label: string,
tone: App.Enums.Tone,
};
export type PageData = {
rows: undefined[],
currentPage: number,
lastPage: number,
perPage: number,
total: number,
from: number,
to: number,
};
}
}
namespace Enums {
export type Tone = 'neutral' | 'info' | 'primary' | 'success' | 'warning' | 'danger';
}
}
declare namespace Illuminate {
export type CursorPaginator<TKey, TValue> = {
data: TKey extends string ? Record<TKey, TValue> : TValue[],
links: {
url: string | null,
label: string,
active: boolean,
}[],
meta: {
path: string,
per_page: number,
next_cursor: string | null,
next_page_url: string | null,
prev_cursor: string | null,
prev_page_url: string | null,
},
};
export type CursorPaginatorInterface<TKey, TValue> = Illuminate.CursorPaginator<TKey, TValue>;
export type LengthAwarePaginator<TKey, TValue> = {
data: TKey extends string ? Record<TKey, TValue> : TValue[],
links: {
url: string | null,
label: string,
active: boolean,
}[],
meta: {
total: number,
current_page: number,
first_page_url: string,
from: number | null,
last_page: number,
last_page_url: string,
next_page_url: string | null,
path: string,
per_page: number,
prev_page_url: string | null,
to: number | null,
},
};
export type LengthAwarePaginatorInterface<TKey, TValue> = Illuminate.LengthAwarePaginator<TKey, TValue>;
}
declare namespace Spatie {
namespace LaravelData {
export type CursorPaginatedDataCollection<TKey, TValue> = Illuminate.CursorPaginator<TKey, TValue>;
export type PaginatedDataCollection<TKey, TValue> = Illuminate.LengthAwarePaginator<TKey, TValue>;
}
}
declare namespace Vevey {
namespace PanelAdmin {
namespace Features {
namespace Bell {
namespace Data {
export type BellData = {
unread: number,
latest: Vevey.PanelAdmin.Features.Bell.Data.BellNotificationData[],
};
export type BellNotificationData = {
id: string,
title: string,
body: string,
tone: App.Enums.Tone,
href: string | null,
linkLabel: string | null,
isRead: boolean,
createdAt: string | null,
};
}
}
namespace Catalog {
namespace Attributes {
namespace Data {
export type AttributeRowData = {
id: string,
name: string,
slug: string,
values: Vevey.PanelAdmin.Features.Catalog.Attributes.Data.AttributeValueRowData[],
};
export type AttributeValueRowData = {
id: string,
value: string,
slug: string,
};
}
}
namespace Categories {
namespace Data {
export type CategoryRowData = {
id: string,
name: string,
slug: string,
parentId: string | null,
description: string | null,
isActive: boolean,
productsCount: number,
hasSubcategories: boolean,
};
}
}
namespace Products {
namespace Data {
export type ProductFormData = {
id: string,
name: string,
slug: string,
sku: string,
barcode: string | null,
description: string | null,
isActive: boolean,
priceCents: number,
promoPriceCents: number | null,
categoryIds: string[],
attributeValueIds: string[],
isDeleted: boolean,
};
export type ProductImageData = {
id: string,
name: string,
url: string,
};
export type ProductRowData = {
id: string,
sku: string,
name: string,
slug: string,
barcode: string | null,
priceCents: number,
promoPriceCents: number | null,
categories: string[],
isActive: boolean,
isDeleted: boolean,
thumbnailUrl: string | null,
updatedAt: string | null,
};
}
}
}
namespace Customers {
namespace Customers {
namespace Data {
export type CustomerAddressData = {
id: string,
label: string | null,
zipCode: string,
street: string,
number: string,
complement: string | null,
district: string,
city: string,
state: string,
isDefault: boolean,
};
export type CustomerContactData = {
id: string,
type: App.Data.Support.OptionData,
value: string,
source: App.Data.Support.OptionData,
isPrimary: boolean,
retiredAt: string | null,
};
export type CustomerDetailData = {
id: string,
name: string,
cpf: string | null,
email: string | null,
hasAccount: boolean,
isDeleted: boolean,
createdAt: string | null,
contacts: Vevey.PanelAdmin.Features.Customers.Customers.Data.CustomerContactData[],
addresses: Vevey.PanelAdmin.Features.Customers.Customers.Data.CustomerAddressData[],
canUpdate: boolean,
canDelete: boolean,
canRestore: boolean,
canAddContact: boolean,
canChangeContacts: boolean,
canAddAddress: boolean,
canChangeAddresses: boolean,
canDeleteAddresses: boolean,
};
export type CustomerRowData = {
id: string,
name: string,
contactType: App.Data.Support.OptionData | null,
contact: string | null,
retiredMatch: string | null,
cpf: string | null,
hasAccount: boolean,
isDeleted: boolean,
createdAt: string | null,
};
}
}
}
namespace Home {
namespace Data {
export type HomeCardData = {
label: string,
count: number,
hint: string,
tone: App.Enums.Tone,
href: string,
};
}
}
namespace Inventory {
namespace StockLevels {
namespace Data {
export type StockLevelRowData = {
productId: string,
sku: string,
name: string,
onHand: number,
reserved: number,
available: number,
reorderPoint: number | null,
isBelowReorderPoint: boolean,
isNegative: boolean,
updatedAt: string | null,
};
}
}
namespace StockMovements {
namespace Data {
export type StockMovementRowData = {
id: string,
createdAt: string | null,
sku: string,
name: string,
reason: App.Data.Support.OptionData,
quantity: number,
balanceAfter: number,
origin: string,
orderId: string | null,
userName: string | null,
note: string | null,
};
}
}
}
namespace Sales {
namespace Orders {
namespace Data {
export type OrderDetailData = {
id: string,
number: string,
createdAt: string | null,
channel: App.Data.Support.OptionData,
paymentStatus: App.Data.Support.OptionData,
fulfillmentStatus: App.Data.Support.OptionData,
deliveryMethod: App.Data.Support.OptionData,
isDelivery: boolean,
customerId: string | null,
customerName: string,
customerPhone: string | null,
customerEmail: string | null,
sellerName: string | null,
address: string | null,
shippingMethod: string | null,
trackingCode: string | null,
subtotalCents: number,
discountCents: number,
shippingCents: number,
totalCents: number,
notices: string[],
items: Vevey.PanelAdmin.Features.Sales.Orders.Data.OrderItemData[],
payments: Vevey.PanelAdmin.Features.Sales.Orders.Data.OrderPaymentData[],
history: Vevey.PanelAdmin.Features.Sales.Orders.Data.OrderHistoryData[],
nextStep: App.Data.Support.OptionData | null,
nextStepTakesTrackingCode: boolean,
canTakeStock: boolean,
canRefund: boolean,
};
export type OrderHistoryData = {
id: string,
createdAt: string | null,
kind: App.Data.Support.OptionData,
status: App.Data.Support.OptionData,
by: string,
};
export type OrderItemData = {
id: string,
sku: string,
name: string,
quantity: number,
unitPriceCents: number,
totalCents: number,
};
export type OrderPaymentData = {
id: string,
method: App.Data.Support.OptionData,
status: App.Data.Support.OptionData,
amountCents: number,
refundableCents: number,
paidAt: string | null,
};
export type OrderRowData = {
id: string,
number: string,
createdAt: string | null,
customerName: string,
totalCents: number,
channel: App.Data.Support.OptionData,
paymentStatus: App.Data.Support.OptionData,
fulfillmentStatus: App.Data.Support.OptionData,
deliveryMethod: App.Data.Support.OptionData,
};
}
}
namespace PointOfSale {
namespace Data {
export type ProductForSaleData = {
id: string,
sku: string,
barcode: string | null,
name: string,
priceCents: number,
};
}
}
}
namespace Team {
namespace Roles {
namespace Data {
export type PermissionGroupData = {
label: string,
resources: Vevey.PanelAdmin.Features.Team.Roles.Data.PermissionResourceData[],
};
export type PermissionResourceData = {
label: string,
permissions: App.Data.Support.OptionData[],
};
export type RoleFormData = {
id: string,
name: string,
label: string,
isBuiltIn: boolean,
permissionIds: string[],
};
export type RoleRowData = {
id: string,
label: string,
permissionsCount: number,
isBuiltIn: boolean,
updatedAt: string | null,
};
}
}
}
}
namespace Shared {
namespace Data {
export type PanelUserData = {
id: string,
name: string,
email: string,
};
}
}
}
namespace PanelSite {
namespace Features {
namespace Account {
namespace Orders {
namespace Data {
export type OrderStepData = {
label: string,
at: string | null,
isDone: boolean,
isCurrent: boolean,
};
export type PixData = {
code: string | null,
expiresAt: string | null,
};
export type SiteOrderDetailData = {
id: string,
number: string,
createdAt: string | null,
situation: App.Data.Support.OptionData,
note: string,
steps: Vevey.PanelSite.Features.Account.Orders.Data.OrderStepData[],
items: Vevey.PanelSite.Features.Account.Orders.Data.SiteOrderItemData[],
shippingCents: number,
discountCents: number,
totalCents: number,
pix: Vevey.PanelSite.Features.Account.Orders.Data.PixData | null,
paymentMethod: string | null,
paidAt: string | null,
isPickup: boolean,
address: string | null,
trackingCode: string | null,
mayStillBePaid: boolean,
canCancel: boolean,
onlyShopCancels: boolean,
};
export type SiteOrderItemData = {
id: string,
name: string,
imageUrl: string | null,
color: string | null,
quantity: number,
unitPriceCents: number,
totalCents: number,
slug: string | null,
};
export type SiteOrderRowData = {
id: string,
number: string,
createdAt: string | null,
situation: App.Data.Support.OptionData,
note: string,
canPay: boolean,
totalCents: number,
items: Vevey.PanelSite.Features.Account.Orders.Data.SiteOrderItemData[],
};
}
namespace Enums {
export type OrderSituation = 'awaiting_payment' | 'payment_late' | 'payment_refused' | 'under_review' | 'received' | 'preparing' | 'ready_for_pickup' | 'ready_to_ship' | 'shipped' | 'picked_up' | 'delivered' | 'refunded' | 'cancelled';
}
}
namespace Profile {
namespace Data {
export type ProfileData = {
name: string,
email: string,
phone: string,
};
}
}
}
namespace Catalog {
namespace Home {
namespace Data {
export type PartyColorData = {
slug: string,
name: string,
};
}
}
namespace Products {
namespace Data {
export type AttributeLineData = {
name: string,
value: string,
};
export type ColorSiblingData = {
productSlug: string,
color: string,
colorName: string,
};
export type FacetData = {
slug: string,
name: string,
options: App.Data.Support.OptionData[],
};
export type ProductDetailData = {
id: string,
slug: string,
name: string,
sku: string,
description: string | null,
priceCents: number,
oldPriceCents: number | null,
imageUrls: string[],
color: string | null,
colorName: string | null,
attributes: Vevey.PanelSite.Features.Catalog.Products.Data.AttributeLineData[],
colors: Vevey.PanelSite.Features.Catalog.Products.Data.ColorSiblingData[],
available: number,
};
}
}
}
namespace Sales {
namespace Cart {
namespace Data {
export type CartData = {
lines: Vevey.PanelSite.Features.Sales.Cart.Data.CartLineData[],
totalCents: number,
canCheckOut: boolean,
};
export type CartLineData = {
productId: string,
slug: string,
name: string,
imageUrl: string | null,
color: string | null,
quantity: number,
unitPriceCents: number,
totalCents: number,
available: number,
isForSale: boolean,
};
}
}
namespace Checkout {
namespace Data {
export type BuyerFormData = {
name: string,
email: string,
phone: string,
};
}
}
}
}
namespace Shared {
namespace Data {
export type ProductCardData = {
id: string,
slug: string,
name: string,
priceCents: number,
oldPriceCents: number | null,
imageUrl: string | null,
color: string | null,
isAvailable: boolean,
};
export type StoreCategoryData = {
slug: string,
name: string,
group: string | null,
groupSlug: string | null,
};
export type StoreData = {
categories: Vevey.PanelSite.Shared.Data.StoreCategoryData[],
cartCount: number,
customerName: string | null,
minutesToPay: number,
};
}
}
}
}
