using Microsoft.AspNetCore.SignalR;
using SoundVault.Web.Domain;
using SoundVault.Web.Hubs;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Application.Cqrs;

public record CreateOrderCommand(
    string OwnerKey,
    string RecipientName,
    string RecipientPhone,
    string DestinationAddress,
    string DeliveryOption,
    string PaymentOption,
    string? BuyerNote,
    string? VoucherCode
);

public class CreateOrderCommandHandler(IVaultDatabase db, IHubContext<LoungeHub> hub)
    : ICommandHandler<CreateOrderCommand, OrderCreationOutcome>
{
    public async Task<OrderCreationOutcome> HandleAsync(
        CreateOrderCommand command,
        CancellationToken cancellationToken = default)
    {
        if (string.IsNullOrWhiteSpace(command.RecipientName) || command.RecipientName.Trim().Length < 2)
        {
            return new OrderCreationOutcome(false, "Укажите корректное имя получателя.", null);
        }

        if (string.IsNullOrWhiteSpace(command.RecipientPhone))
        {
            return new OrderCreationOutcome(false, "Укажите контактный телефон.", null);
        }

        // при самовывозе не заставляем вводить адрес руками
        string effectiveAddress = command.DeliveryOption == ShippingOption.ShowroomPickup &&
                                  string.IsNullOrWhiteSpace(command.DestinationAddress)
            ? "Шоурум SoundVault: Москва, ул. Покровка, 28, стр. 2"
            : command.DestinationAddress.Trim();

        if (string.IsNullOrWhiteSpace(effectiveAddress))
        {
            return new OrderCreationOutcome(false, "Укажите адрес доставки.", null);
        }

        var outcome = db.PlaceOrderAtomic(
            command.OwnerKey,
            command.RecipientName,
            command.RecipientPhone,
            effectiveAddress,
            command.PaymentOption,
            command.BuyerNote,
            command.DeliveryOption,
            command.VoucherCode);

        if (outcome.Ok && outcome.Order != null)
        {
            await hub.Clients.Group("SoundVaultStaff").SendAsync("FreshOrderAlert", new
            {
                referenceCode = outcome.Order.ReferenceCode,
                recipientName = outcome.Order.RecipientName,
                grandTotal = outcome.Order.GrandTotal
            }, cancellationToken);
        }

        return outcome;
    }
}
