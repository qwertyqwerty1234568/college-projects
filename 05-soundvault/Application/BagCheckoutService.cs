using SoundVault.Web.Domain;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Application;

public class BagCheckoutService(IVaultDatabase db)
{
    public BagSummaryModel GetSummary(string ownerKey)
    {
        var bag = db.GetBag(ownerKey);
        var fee = ShippingOption.ComputeCost(bag.MerchandiseSum, ShippingOption.Courier);
        var missing = Math.Max(0m, ShippingOption.FreeCourierThreshold - bag.MerchandiseSum);
        return new BagSummaryModel(
            bag.OwnerKey,
            bag.Lines,
            bag.TotalUnits,
            bag.MerchandiseSum,
            fee,
            ShippingOption.FreeCourierThreshold,
            missing
        );
    }

    public ShoppingBag Add(string ownerKey, int instrumentId, int qty)
    {
        db.PutIntoBag(ownerKey, instrumentId, qty);
        return db.GetBag(ownerKey);
    }

    public ShoppingBag UpdateQuantity(string ownerKey, int instrumentId, int qty)
    {
        db.SetBagLineQuantity(ownerKey, instrumentId, qty);
        return db.GetBag(ownerKey);
    }

    public ShoppingBag RemoveLine(string ownerKey, int instrumentId)
    {
        db.DeleteBagLine(ownerKey, instrumentId);
        return db.GetBag(ownerKey);
    }

    public void Clear(string ownerKey) => db.EmptyBag(ownerKey);
}
