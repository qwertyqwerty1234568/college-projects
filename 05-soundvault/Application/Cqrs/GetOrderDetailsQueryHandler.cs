using SoundVault.Web.Domain;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Application.Cqrs;

public record GetOrderDetailsQuery(string OrderId, string? ActorOwnerKey, bool IsStaff);

public class GetOrderDetailsQueryHandler(IVaultDatabase db)
    : IQueryHandler<GetOrderDetailsQuery, OrderDetailsDto?>
{
    public Task<OrderDetailsDto?> HandleAsync(
        GetOrderDetailsQuery query,
        CancellationToken cancellationToken = default)
    {
        var order = db.FindOrderById(query.OrderId);
        if (order == null) return Task.FromResult<OrderDetailsDto?>(null);

        // чужой заказ смотреть нельзя, кроме модератора и админа
        if (!query.IsStaff && order.OwnerKey != query.ActorOwnerKey)
        {
            return Task.FromResult<OrderDetailsDto?>(null);
        }

        var dto = new OrderDetailsDto(
            Id: order.Id,
            ReferenceCode: order.ReferenceCode,
            OwnerKey: order.OwnerKey,
            RecipientName: order.RecipientName,
            RecipientPhone: order.RecipientPhone,
            DestinationAddress: order.DestinationAddress,
            DeliveryOption: order.DeliveryOption,
            PaymentOption: order.PaymentOption,
            BuyerNote: order.BuyerNote,
            AppliedVoucher: order.AppliedVoucher,
            MerchandiseSubtotal: order.MerchandiseSubtotal,
            VoucherDiscount: order.VoucherDiscount,
            DeliveryFee: order.DeliveryFee,
            GrandTotal: order.GrandTotal,
            CurrentStage: order.CurrentStage,
            PlacedAt: order.PlacedAt,
            Lines: order.Lines.Select(l => new OrderLineItem
            {
                InstrumentId = l.InstrumentId,
                Title = l.Title,
                ArtworkPath = l.ArtworkPath,
                UnitPrice = l.UnitPrice,
                Quantity = l.Quantity
            }).ToList(),
            Timeline: order.Timeline.Select(t => new OrderStageEvent
            {
                Stage = t.Stage,
                Remark = t.Remark,
                OccurredAt = t.OccurredAt
            }).ToList()
        );

        return Task.FromResult<OrderDetailsDto?>(dto);
    }
}
