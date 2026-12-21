namespace SoundVault.Web.Domain;

public record ShowcaseCardModel(
    int Id,
    string Title,
    string Maker,
    string Section,
    string GearType,
    string UsageContext,
    string OriginCountry,
    int ReleaseYear,
    int WarrantyMonths,
    List<string> Tags,
    string Summary,
    decimal BasePrice,
    decimal FinalPrice,
    bool HasClearanceDiscount,
    int DiscountRate,
    int StockUnits,
    bool IsSoldOut,
    string ArtworkPath,
    bool IsSpotlight,
    double AverageStars,
    int ReviewsTotal,
    bool IsBookmarked,
    bool IsInVersus,
    Dictionary<string, string> TechSpecs,
    int LikesCount = 0,
    bool IsLiked = false
);

public record InstrumentDetailModel(
    InstrumentItem Instrument,
    List<ListenerReview> Reviews,
    double AverageStars,
    bool IsBookmarked,
    bool IsInVersus,
    bool IsWatchingRestock,
    List<ShowcaseCardModel> RelatedItems,
    int LikesCount = 0,
    bool IsLiked = false
);

public record BagSummaryModel(
    string OwnerKey,
    List<BagLineItem> Lines,
    int TotalUnits,
    decimal MerchandiseSum,
    decimal CourierFee,
    decimal FreeCourierThreshold,
    decimal MissingForFreeCourier
);

public record AccountSummaryModel(
    string AccountId,
    string Email,
    string DisplayName,
    string PhoneNumber,
    string AccessRole,
    DateTime RegisteredAt
);

public record ReviewModerationModel(
    string Id,
    int InstrumentId,
    string InstrumentTitle,
    string AuthorName,
    int Stars,
    string Body,
    DateTime PublishedAt,
    string? StudioResponse,
    string? ResponderName,
    DateTime? RespondedAt
);

public record ShowcaseFilter(
    string? Section = null,
    string? GearType = null,
    string? Maker = null,
    string[]? Makers = null,
    string? Search = null,
    string? Sort = null,
    bool OnlyClearance = false,
    bool OnlyAvailable = false,
    bool OnlySpotlight = false,
    int? MinRating = null,
    string? Usage = null,
    string[]? Tags = null,
    int[]? Years = null,
    decimal? MinPrice = null,
    decimal? MaxPrice = null
);

public record FacetOption(string Value, int Count);

public record ShowcaseFacetsResult(
    int TotalCount,
    List<FacetOption> Sections,
    List<FacetOption> GearTypes,
    List<FacetOption> Makers,
    List<FacetOption> Years,
    List<FacetOption> Usages,
    List<FacetOption> Tags,
    int Rating4Count,
    int Rating5Count,
    int AvailableCount,
    int ClearanceCount,
    int SpotlightCount,
    decimal MinPriceBound,
    decimal MaxPriceBound
);

public record VersusToggleResult(
    bool Ok,
    bool Active,
    string TargetGearType,
    int GroupCount,
    int TotalCount,
    List<int> AllComparedIds,
    List<int> GroupIds,
    string? Message
);

public record VersusGroupModel(
    string GearType,
    List<ShowcaseCardModel> Items,
    List<ShowcaseCardModel> CompatibleSuggestions
);

public record VersusStateModel(
    List<VersusGroupModel> Groups,
    string? ActiveGroup
);

public record OrderCreationOutcome(bool Ok, string? ErrorText, VaultOrder? Order);

public record OrderMutationOutcome(bool Ok, string? ErrorText);

public record InstrumentMutationOutcome(
    bool Ok,
    string? ErrorText,
    InstrumentItem? Item = null,
    List<string>? NotifiedOwnerKeys = null
);

public record OrderDetailsDto(
    string Id,
    string ReferenceCode,
    string OwnerKey,
    string RecipientName,
    string RecipientPhone,
    string DestinationAddress,
    string DeliveryOption,
    string PaymentOption,
    string? BuyerNote,
    string? AppliedVoucher,
    decimal MerchandiseSubtotal,
    decimal VoucherDiscount,
    decimal DeliveryFee,
    decimal GrandTotal,
    string CurrentStage,
    DateTime PlacedAt,
    List<OrderLineItem> Lines,
    List<OrderStageEvent> Timeline
);

public record PrivilegeStatusModel(
    string TierName,
    string NextTierName,
    decimal TotalSpent,
    decimal NextTierThreshold,
    int ProgressPercent,
    bool FreeDeliveryPrivilege,
    string RecommendedVoucher,
    List<string> Perks
);
