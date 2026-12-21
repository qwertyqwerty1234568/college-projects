using Microsoft.AspNetCore.Antiforgery;
using Microsoft.AspNetCore.Mvc;
using SoundVault.Web.Application;
using SoundVault.Web.Domain;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Controllers;

[ApiController]
[Route("api/bag")]
public class BagController(
    IAntiforgery antiforgery,
    IVaultDatabase db,
    BagCheckoutService bags) : ControllerBase
{
    [HttpGet("summary")]
    public IActionResult GetSummary()
    {
        var ownerKey = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        if (string.IsNullOrEmpty(ownerKey))
        {
            return Ok(new
            {
                units = 0,
                merchandiseSum = 0m,
                courierFee = ShippingOption.CourierTariff,
                freeThreshold = ShippingOption.FreeCourierThreshold,
                missingForFree = ShippingOption.FreeCourierThreshold,
                lines = Array.Empty<object>()
            });
        }

        var summary = bags.GetSummary(ownerKey);
        return Ok(new
        {
            units = summary.TotalUnits,
            merchandiseSum = summary.MerchandiseSum,
            courierFee = summary.CourierFee,
            freeThreshold = summary.FreeCourierThreshold,
            missingForFree = summary.MissingForFreeCourier,
            lines = summary.Lines.Select(l => new
            {
                instrumentId = l.InstrumentId,
                title = l.Title,
                artworkPath = l.ArtworkPath,
                unitPrice = l.UnitPrice,
                quantity = l.Quantity,
                lineTotal = l.LineTotal
            })
        });
    }

    [HttpPost("add")]
    public async Task<IActionResult> Add([FromForm] int? id, [FromForm] int? qty)
    {
        if (!await ValidateCsrfAsync()) return BadRequest(new { ok = false, message = "Ошибка CSRF." });
        if (!id.HasValue) return Ok(new { ok = false, message = "Инструмент не найден." });

        int itemId = id.Value;
        int amount = Math.Max(1, qty ?? 1);

        var item = db.FindInstrument(itemId);
        if (item == null) return Ok(new { ok = false, message = "Инструмент не найден." });
        if (item.IsSoldOut) return Ok(new { ok = false, message = "Позиция раскуплена. Подпишитесь на поступление!" });

        var ownerKey = VisitorIdentityResolver.ResolveOwnerKey(HttpContext);
        int currentQty = db.GetBag(ownerKey).Lines.FirstOrDefault(l => l.InstrumentId == itemId)?.Quantity ?? 0;
        // не даем положить в корзину больше чем есть на складе
        if (currentQty >= item.StockUnits)
        {
            return Ok(new
            {
                ok = false,
                message = $"На складе всего {item.StockUnits} шт. — достигнут максимум."
            });
        }

        var bag = bags.Add(ownerKey, itemId, amount);
        return Ok(new
        {
            ok = true,
            message = "Добавлено в корзину",
            units = bag.TotalUnits,
            merchandiseSum = bag.MerchandiseSum
        });
    }

    [HttpPost("set-qty")]
    public async Task<IActionResult> SetQuantity([FromForm] int? id, [FromForm] int? qty)
    {
        if (!await ValidateCsrfAsync()) return BadRequest(new { ok = false });
        if (!id.HasValue || !qty.HasValue) return BadRequest(new { ok = false });

        int itemId = id.Value;
        int targetQty = qty.Value;

        var ownerKey = VisitorIdentityResolver.ResolveOwnerKey(HttpContext);
        var bag = bags.UpdateQuantity(ownerKey, itemId, targetQty);
        var line = bag.Lines.FirstOrDefault(l => l.InstrumentId == itemId);
        int actualQty = line?.Quantity ?? 0;

        var courierFee = ShippingOption.ComputeCost(bag.MerchandiseSum, ShippingOption.Courier);
        var missingForFree = Math.Max(0m, ShippingOption.FreeCourierThreshold - bag.MerchandiseSum);

        return Ok(new
        {
            ok = true,
            lineTotal = line?.LineTotal ?? 0m,
            lineQty = actualQty,
            stockCapped = targetQty > 0 && actualQty < targetQty,
            units = bag.TotalUnits,
            merchandiseSum = bag.MerchandiseSum,
            courierFee,
            missingForFree
        });
    }

    [HttpPost("remove")]
    public async Task<IActionResult> Remove([FromForm] int? id)
    {
        if (!await ValidateCsrfAsync()) return BadRequest(new { ok = false });
        if (!id.HasValue) return BadRequest(new { ok = false });

        var ownerKey = VisitorIdentityResolver.ResolveOwnerKey(HttpContext);
        var bag = bags.RemoveLine(ownerKey, id.Value);
        var courierFee = ShippingOption.ComputeCost(bag.MerchandiseSum, ShippingOption.Courier);
        var missingForFree = Math.Max(0m, ShippingOption.FreeCourierThreshold - bag.MerchandiseSum);

        return Ok(new
        {
            ok = true,
            message = "Позиция убрана из корзины",
            units = bag.TotalUnits,
            merchandiseSum = bag.MerchandiseSum,
            courierFee,
            missingForFree
        });
    }

    [HttpPost("voucher")]
    public async Task<IActionResult> ApplyVoucher([FromForm] string? code)
    {
        if (!await ValidateCsrfAsync()) return BadRequest(new { ok = false });

        var ownerKey = VisitorIdentityResolver.ResolveOwnerKey(HttpContext);
        var summary = bags.GetSummary(ownerKey);

        if (string.IsNullOrWhiteSpace(code))
        {
            return Ok(new
            {
                ok = false,
                message = "Введите промокод.",
                subtotal = summary.MerchandiseSum,
                discount = 0m,
                courierFee = summary.CourierFee,
                grandTotal = summary.MerchandiseSum + summary.CourierFee
            });
        }

        var voucher = db.ResolveVoucher(code);
        if (voucher == null)
        {
            return Ok(new
            {
                ok = false,
                message = $"Промокод «{code.Trim()}» не найден.",
                subtotal = summary.MerchandiseSum,
                discount = 0m,
                courierFee = summary.CourierFee,
                grandTotal = summary.MerchandiseSum + summary.CourierFee
            });
        }

        if (summary.MerchandiseSum < voucher.MinimumSpend)
        {
            return Ok(new
            {
                ok = false,
                message = $"Промокод {voucher.Code} действует от {voucher.MinimumSpend:N0} ₽.",
                subtotal = summary.MerchandiseSum,
                discount = 0m,
                courierFee = summary.CourierFee,
                grandTotal = summary.MerchandiseSum + summary.CourierFee
            });
        }

        decimal discount = voucher.PercentOff > 0
            ? Math.Round(summary.MerchandiseSum * voucher.PercentOff / 100m, 0)
            : 0m;
        decimal fee = ShippingOption.ComputeCost(summary.MerchandiseSum - discount, ShippingOption.Courier, voucher.GrantsFreeDelivery);
        decimal total = Math.Max(0m, summary.MerchandiseSum - discount + fee);

        return Ok(new
        {
            ok = true,
            code = voucher.Code,
            caption = voucher.Caption,
            percentOff = voucher.PercentOff,
            grantsFreeDelivery = voucher.GrantsFreeDelivery,
            discount,
            courierFee = fee,
            subtotal = summary.MerchandiseSum,
            grandTotal = total,
            message = $"Промокод {voucher.Code} применён: {voucher.Caption}."
        });
    }

    private async Task<bool> ValidateCsrfAsync()
    {
        try
        {
            await antiforgery.ValidateRequestAsync(HttpContext);
            return true;
        }
        catch (AntiforgeryValidationException)
        {
            return false;
        }
    }
}
