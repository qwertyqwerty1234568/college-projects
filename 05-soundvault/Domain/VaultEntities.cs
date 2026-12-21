namespace SoundVault.Web.Domain;

public static class VaultRoles
{
    public const string Director = "Director";
    public const string Curator = "Curator";
    public const string Member = "Member";

    public static readonly string[] All = [Director, Curator, Member];

    public static string ToDisplayName(string role) => role switch
    {
        Director => "Админ",
        Curator => "Модератор",
        Member => "Клиент",
        _ => "Гость"
    };
}

public class VaultAccount
{
    public string AccountId { get; set; } = Guid.NewGuid().ToString("N");
    public string Email { get; set; } = string.Empty;
    public string PasswordDigest { get; set; } = string.Empty;
    public string DisplayName { get; set; } = string.Empty;
    public string PhoneNumber { get; set; } = string.Empty;
    public string AccessRole { get; set; } = VaultRoles.Member;
    public DateTime RegisteredAt { get; set; } = DateTime.UtcNow;
}

public class InstrumentItem
{
    public int Id { get; set; }
    public string Title { get; set; } = string.Empty;
    public string Maker { get; set; } = string.Empty;
    public string Section { get; set; } = string.Empty;
    public string GearType { get; set; } = string.Empty;
    public string UsageContext { get; set; } = string.Empty;
    public string OriginCountry { get; set; } = string.Empty;
    public int ReleaseYear { get; set; } = 2024;
    public int WarrantyMonths { get; set; } = 24;
    public List<string> Tags { get; set; } = [];
    public string Summary { get; set; } = string.Empty;
    public string EditorialNotes { get; set; } = string.Empty;
    public decimal BasePrice { get; set; }
    public int StockUnits { get; set; }
    public string ArtworkPath { get; set; } = string.Empty;
    public Dictionary<string, string> TechSpecs { get; set; } = new();
    public bool IsSpotlight { get; set; }
    public DateTime AddedAt { get; set; } = DateTime.UtcNow;

    // если на складе осталось 1 или 2 штуки, автоматом включаем уценку 30%
    public bool HasClearanceDiscount => StockUnits > 0 && StockUnits < 3;
    public int DiscountRate => HasClearanceDiscount ? 30 : 0;
    public decimal FinalPrice => HasClearanceDiscount ? Math.Round(BasePrice * 0.70m, 2) : BasePrice;
    public bool IsSoldOut => StockUnits <= 0;
}

public class ListenerReview
{
    public string Id { get; set; } = Guid.NewGuid().ToString("N");
    public int InstrumentId { get; set; }
    public string AccountId { get; set; } = string.Empty;
    public string AuthorName { get; set; } = string.Empty;
    public int Stars { get; set; } = 5;
    public string Body { get; set; } = string.Empty;
    public DateTime PublishedAt { get; set; } = DateTime.UtcNow;

    public string? StudioResponse { get; set; }
    public string? ResponderName { get; set; }
    public DateTime? RespondedAt { get; set; }
}

public class BagLineItem
{
    public int InstrumentId { get; set; }
    public string Title { get; set; } = string.Empty;
    public string ArtworkPath { get; set; } = string.Empty;
    public decimal UnitPrice { get; set; }
    public int Quantity { get; set; }
    public decimal LineTotal => UnitPrice * Quantity;
}

public class ShoppingBag
{
    public string OwnerKey { get; set; } = string.Empty;
    public List<BagLineItem> Lines { get; set; } = [];
    public int TotalUnits => Lines.Sum(x => x.Quantity);
    public decimal MerchandiseSum => Lines.Sum(x => x.LineTotal);
}

public static class OrderStage
{
    public const string Created = "Создан";
    public const string Confirmed = "Подтверждён";
    public const string Paid = "Оплачен";
    public const string Dispatched = "Передан в доставку";
    public const string Delivered = "Получен";
    public const string Cancelled = "Аннулирован";

    public static readonly string[] All = [Created, Confirmed, Paid, Dispatched, Delivered, Cancelled];
}

public static class ShippingOption
{
    public const string Courier = "Курьер по городу";
    public const string ShowroomPickup = "Самовывоз из шоурума";

    public const decimal FreeCourierThreshold = 6000m;
    public const decimal CourierTariff = 550m;

    public static decimal ComputeCost(decimal netMerchandiseSum, string option, bool freeShippingVoucher = false)
    {
        if (option == ShowroomPickup || freeShippingVoucher) return 0m;
        return netMerchandiseSum >= FreeCourierThreshold ? 0m : CourierTariff;
    }
}

public class PromoVoucher
{
    public string Code { get; set; } = string.Empty;
    public string Caption { get; set; } = string.Empty;
    public int PercentOff { get; set; }
    public bool GrantsFreeDelivery { get; set; }
    public decimal MinimumSpend { get; set; }
}

public class OrderLineItem
{
    public int InstrumentId { get; set; }
    public string Title { get; set; } = string.Empty;
    public string ArtworkPath { get; set; } = string.Empty;
    public decimal UnitPrice { get; set; }
    public int Quantity { get; set; }
    public decimal LineTotal => UnitPrice * Quantity;
}

public class OrderStageEvent
{
    public string Stage { get; set; } = string.Empty;
    public string Remark { get; set; } = string.Empty;
    public DateTime OccurredAt { get; set; } = DateTime.UtcNow;
}

public class VaultOrder
{
    public string Id { get; set; } = Guid.NewGuid().ToString("N");
    public string ReferenceCode { get; set; } = string.Empty;
    public string OwnerKey { get; set; } = string.Empty;
    public string RecipientName { get; set; } = string.Empty;
    public string RecipientPhone { get; set; } = string.Empty;
    public string DestinationAddress { get; set; } = string.Empty;
    public string DeliveryOption { get; set; } = ShippingOption.Courier;
    public string PaymentOption { get; set; } = "Банковская карта онлайн";
    public string? BuyerNote { get; set; }
    public string? AppliedVoucher { get; set; }
    public decimal MerchandiseSubtotal { get; set; }
    public decimal VoucherDiscount { get; set; }
    public decimal DeliveryFee { get; set; }
    public decimal GrandTotal { get; set; }
    public string CurrentStage { get; set; } = OrderStage.Created;
    public List<OrderLineItem> Lines { get; set; } = [];
    public List<OrderStageEvent> Timeline { get; set; } = [];
    public DateTime PlacedAt { get; set; } = DateTime.UtcNow;
}

public class UserAlert
{
    public string Id { get; set; } = Guid.NewGuid().ToString("N");
    public string OwnerKey { get; set; } = string.Empty;
    public string Heading { get; set; } = string.Empty;
    public string Details { get; set; } = string.Empty;
    public string? TargetPath { get; set; }
    public bool Seen { get; set; }
    public DateTime CreatedAt { get; set; } = DateTime.UtcNow;
}

public class BookmarkEntry
{
    public string OwnerKey { get; set; } = string.Empty;
    public int InstrumentId { get; set; }
    public DateTime SavedAt { get; set; } = DateTime.UtcNow;
}

public class LikeEntry
{
    public string OwnerKey { get; set; } = string.Empty;
    public int InstrumentId { get; set; }
    public DateTime LikedAt { get; set; } = DateTime.UtcNow;
}

public class RestockAlert
{
    public string OwnerKey { get; set; } = string.Empty;
    public string ContactEmail { get; set; } = string.Empty;
    public int InstrumentId { get; set; }
    public DateTime RequestedAt { get; set; } = DateTime.UtcNow;
    public bool AlertDispatched { get; set; }
}

public class SupportDialogEntry
{
    public string Id { get; set; } = Guid.NewGuid().ToString("N");
    public string AuthorKey { get; set; } = string.Empty;
    public string AuthorName { get; set; } = string.Empty;
    public string AuthorRole { get; set; } = VaultRoles.Member;
    public string Text { get; set; } = string.Empty;
    public string? OrderReference { get; set; }
    public bool IsOrderTicket => !string.IsNullOrEmpty(OrderReference);
    public bool IsClosed { get; set; }
    public string? ParentEntryId { get; set; }
    public string? ParentAuthor { get; set; }
    public string? ParentSnippet { get; set; }
    public DateTime SentAt { get; set; } = DateTime.UtcNow;
}
