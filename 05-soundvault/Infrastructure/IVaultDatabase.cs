using SoundVault.Web.Domain;

namespace SoundVault.Web.Infrastructure;

public interface IVaultDatabase
{
    List<InstrumentItem> ListInstruments();
    InstrumentItem? FindInstrument(int id);
    InstrumentItem InsertInstrument(InstrumentItem item);
    void UpdateInstrument(InstrumentItem item);
    bool RemoveInstrument(int id);
    List<string> SetStockWithWaitlistAlerts(int id, int newUnits);

    List<VaultAccount> ListAccounts();
    VaultAccount? FindAccountByEmail(string email);
    VaultAccount? FindAccountById(string accountId);
    void InsertAccount(VaultAccount account);
    void ChangeAccountRole(string accountId, string newRole);
    void ChangeAccountPassword(string accountId, string newDigest);
    bool RemoveAccount(string accountId);

    ShoppingBag GetBag(string ownerKey);
    void PutIntoBag(string ownerKey, int instrumentId, int qty);
    void SetBagLineQuantity(string ownerKey, int instrumentId, int qty);
    void DeleteBagLine(string ownerKey, int instrumentId);
    void EmptyBag(string ownerKey);

    List<VaultOrder> ListAllOrders();
    List<VaultOrder> ListOwnerOrders(string ownerKey);
    VaultOrder? FindOrderById(string id);
    VaultOrder? FindOrderByCode(string referenceCode);
    OrderCreationOutcome PlaceOrderAtomic(
        string ownerKey,
        string recipientName,
        string recipientPhone,
        string destinationAddress,
        string paymentOption,
        string? buyerNote,
        string deliveryOption = ShippingOption.Courier,
        string? voucherCode = null);
    void AdvanceOrderStage(string orderId, string nextStage);
    OrderMutationOutcome UpdateOrderDetails(
        string orderId,
        string recipientName,
        string recipientPhone,
        string destinationAddress,
        string? buyerNote,
        string nextStage);
    OrderMutationOutcome CancelOrder(string orderId, string actorKey, bool isStaff);
    OrderMutationOutcome MarkOrderPaid(string orderId, string actorKey, bool isStaff);
    bool RemoveOrder(string orderId);
    PromoVoucher? ResolveVoucher(string? code);
    List<PromoVoucher> ListVouchers();

    List<ListenerReview> ListAllReviews();
    ListenerReview? FindReview(string reviewId);
    List<ListenerReview> ListInstrumentReviews(int instrumentId);
    void InsertReview(ListenerReview review);
    void AttachStudioResponse(string reviewId, string responderName, string responseText);
    bool RemoveReview(string reviewId);

    List<int> ListBookmarkedIds(string ownerKey);
    bool ToggleBookmark(string ownerKey, int instrumentId);
    List<int> ListLikedIds(string ownerKey);
    Dictionary<int, int> GetAllLikesCounts();
    int CountInstrumentLikes(int instrumentId);
    (bool Liked, int TotalLikes) ToggleLike(string ownerKey, int instrumentId);
    List<int> ListVersusIds(string ownerKey);
    Dictionary<string, List<int>> ListVersusGroups(string ownerKey);
    bool ToggleVersus(string ownerKey, int instrumentId);
    VersusToggleResult ToggleVersusGrouped(string ownerKey, int instrumentId);
    void ClearVersusGroup(string ownerKey, string gearType);
    void ClearVersus(string ownerKey);
    List<RestockAlert> ListRestockAlerts(string ownerKey);
    bool SubscribeRestockAlert(string ownerKey, string email, int instrumentId);
    void UnsubscribeRestockAlert(string ownerKey, int instrumentId);

    List<UserAlert> ListAlerts(string ownerKey);
    void PushAlert(UserAlert alert);
    void MarkAlertSeen(string ownerKey, string alertId);
    void MarkAlertsSeenBatch(string ownerKey, IEnumerable<string> alertIds);

    List<SupportDialogEntry> ListDialogEntries(bool ticketsOnly = false);
    SupportDialogEntry? FindDialogEntry(string entryId);
    void AppendDialogEntry(SupportDialogEntry entry);
    bool RemoveDialogEntry(string entryId);
    bool SetDialogTicketClosed(string entryId, bool isClosed);
}
