using System.ComponentModel.DataAnnotations;
using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.Mvc.RazorPages;
using SoundVault.Web.Application;
using SoundVault.Web.Application.Cqrs;
using SoundVault.Web.Domain;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Pages.Checkout;

public class IndexModel(
    BagCheckoutService bags,
    IVaultDatabase db,
    ICommandHandler<CreateOrderCommand, OrderCreationOutcome> createOrderHandler) : PageModel
{
    public BagSummaryModel BagSummary { get; private set; } = null!;
    public List<PromoVoucher> Vouchers { get; private set; } = [];

    [BindProperty] public CheckoutInput Input { get; set; } = new();

    public IActionResult OnGet(string? voucher = null)
    {
        var ownerKey = VisitorIdentityResolver.ResolveOwnerKey(HttpContext);
        BagSummary = bags.GetSummary(ownerKey);
        if (BagSummary.Lines.Count == 0)
        {
            TempData["VaultError"] = "Корзина пуста. Добавьте инструменты перед оформлением.";
            return RedirectToPage("/Bag/Index");
        }

        Vouchers = db.ListVouchers();
        if (string.IsNullOrEmpty(Input.RecipientName) && User.Identity?.IsAuthenticated == true)
        {
            Input.RecipientName = VisitorIdentityResolver.ResolveDisplayName(HttpContext);
            Input.RecipientPhone = User.FindFirst("Phone")?.Value ?? "";
        }
        Input.VoucherCode = voucher;
        return Page();
    }

    public async Task<IActionResult> OnPostAsync()
    {
        var ownerKey = VisitorIdentityResolver.ResolveOwnerKey(HttpContext);
        BagSummary = bags.GetSummary(ownerKey);
        Vouchers = db.ListVouchers();

        if (BagSummary.Lines.Count == 0)
        {
            ModelState.AddModelError("", "Ваша корзина пуста.");
            return Page();
        }

        if (Input.DeliveryOption == ShippingOption.ShowroomPickup && string.IsNullOrWhiteSpace(Input.DestinationAddress))
        {
            Input.DestinationAddress = "Шоурум SoundVault: Москва, ул. Покровка, 28, стр. 2";
            ModelState.Remove("Input.DestinationAddress");
        }

        if (!string.IsNullOrWhiteSpace(Input.VoucherCode))
        {
            var v = db.ResolveVoucher(Input.VoucherCode);
            if (v == null)
            {
                ModelState.AddModelError("Input.VoucherCode", $"Промокод «{Input.VoucherCode.Trim()}» не найден.");
            }
            else if (BagSummary.MerchandiseSum < v.MinimumSpend)
            {
                ModelState.AddModelError("Input.VoucherCode", $"Промокод {v.Code} действует от {v.MinimumSpend:N0} ₽.");
            }
        }

        if (!ModelState.IsValid) return Page();

        var outcome = await createOrderHandler.HandleAsync(new CreateOrderCommand(
            OwnerKey: ownerKey,
            RecipientName: Input.RecipientName,
            RecipientPhone: Input.RecipientPhone,
            DestinationAddress: Input.DestinationAddress,
            DeliveryOption: Input.DeliveryOption,
            PaymentOption: Input.PaymentOption,
            BuyerNote: Input.BuyerNote,
            VoucherCode: Input.VoucherCode));

        if (!outcome.Ok || outcome.Order == null)
        {
            ModelState.AddModelError("", outcome.ErrorText ?? "Ошибка оформления заказа.");
            return Page();
        }

        if (outcome.Order.PaymentOption.Contains("онлайн", StringComparison.OrdinalIgnoreCase) ||
            outcome.Order.PaymentOption.Contains("СБП", StringComparison.OrdinalIgnoreCase))
        {
            return RedirectToPage("/Checkout/Pay", new { orderId = outcome.Order.Id });
        }

        TempData["VaultSuccess"] = $"Заказ {outcome.Order.ReferenceCode} успешно оформлен!";
        return RedirectToPage("/Checkout/Complete", new { orderId = outcome.Order.Id });
    }

    public class CheckoutInput
    {
        [Required(ErrorMessage = "Укажите имя получателя")]
        [StringLength(100, MinimumLength = 2, ErrorMessage = "Имя должно содержать от 2 до 100 символов")]
        public string RecipientName { get; set; } = string.Empty;

        [Required(ErrorMessage = "Укажите контактный телефон")]
        [RegularExpression(@"^(\+7|8)?[\s\-]?\(?[489][0-9]{2}\)?[\s\-]?[0-9]{3}[\s\-]?[0-9]{2}[\s\-]?[0-9]{2}$", ErrorMessage = "Введите номер РФ в формате +7 (999) 123-45-67")]
        public string RecipientPhone { get; set; } = string.Empty;

        [Required(ErrorMessage = "Укажите адрес доставки")]
        [StringLength(250, MinimumLength = 5, ErrorMessage = "Адрес должен содержать от 5 до 250 символов")]
        public string DestinationAddress { get; set; } = string.Empty;

        [Required]
        public string DeliveryOption { get; set; } = ShippingOption.Courier;

        [Required]
        public string PaymentOption { get; set; } = "Банковская карта онлайн";

        [StringLength(40, ErrorMessage = "Промокод слишком длинный")]
        public string? VoucherCode { get; set; }

        [StringLength(500, ErrorMessage = "Комментарий не должен превышать 500 символов")]
        public string? BuyerNote { get; set; }
    }
}
