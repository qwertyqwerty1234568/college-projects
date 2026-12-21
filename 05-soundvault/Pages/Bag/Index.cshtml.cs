using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.Mvc.RazorPages;
using SoundVault.Web.Application;
using SoundVault.Web.Domain;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Pages.Bag;

public class IndexModel(BagCheckoutService bags, IVaultDatabase db) : PageModel
{
    public BagSummaryModel Summary { get; private set; } = new("", [], 0, 0m, ShippingOption.CourierTariff, ShippingOption.FreeCourierThreshold, ShippingOption.FreeCourierThreshold);
    public List<PromoVoucher> Vouchers { get; private set; } = [];

    public void OnGet()
    {
        var ownerKey = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        Summary = string.IsNullOrEmpty(ownerKey)
            ? new BagSummaryModel("", [], 0, 0m, ShippingOption.CourierTariff, ShippingOption.FreeCourierThreshold, ShippingOption.FreeCourierThreshold)
            : bags.GetSummary(ownerKey);
        Vouchers = db.ListVouchers();
    }

    public IActionResult OnPostClear()
    {
        var ownerKey = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        if (!string.IsNullOrEmpty(ownerKey)) bags.Clear(ownerKey);
        return RedirectToPage();
    }
}
