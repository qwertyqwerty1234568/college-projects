using Microsoft.AspNetCore.SignalR;
using SoundVault.Web.Domain;
using SoundVault.Web.Hubs;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Application.Cqrs;

public record UpdateInstrumentCommand(
    int Id,
    string Title,
    string Maker,
    string Section,
    string GearType,
    string? UsageContext,
    string? OriginCountry,
    int ReleaseYear,
    int WarrantyMonths,
    List<string>? Tags,
    string Summary,
    string? EditorialNotes,
    decimal BasePrice,
    int StockUnits,
    string ArtworkPath,
    bool IsSpotlight,
    Dictionary<string, string>? TechSpecs
);

public class UpdateInstrumentCommandHandler(IVaultDatabase db, IHubContext<LoungeHub> hub)
    : ICommandHandler<UpdateInstrumentCommand, InstrumentMutationOutcome>
{
    public async Task<InstrumentMutationOutcome> HandleAsync(
        UpdateInstrumentCommand command,
        CancellationToken cancellationToken = default)
    {
        var existing = db.FindInstrument(command.Id);
        if (existing == null)
        {
            return new InstrumentMutationOutcome(false, "Инструмент не найден.");
        }

        if (string.IsNullOrWhiteSpace(command.Title) || command.Title.Trim().Length < 2)
        {
            return new InstrumentMutationOutcome(false, "Название инструмента должно содержать минимум 2 символа.");
        }

        if (command.BasePrice <= 0)
        {
            return new InstrumentMutationOutcome(false, "Базовая цена должна быть больше нуля.");
        }

        if (command.StockUnits < 0)
        {
            return new InstrumentMutationOutcome(false, "Количество на складе не может быть отрицательным.");
        }

        int targetStock = Math.Max(0, command.StockUnits);

        // сначала обновляем карточку, потом отдельно меняем остаток чтобы сработали оповещения о поступлении
        db.UpdateInstrument(new InstrumentItem
        {
            Id = command.Id,
            Title = command.Title.Trim(),
            Maker = string.IsNullOrWhiteSpace(command.Maker) ? existing.Maker : command.Maker.Trim(),
            Section = string.IsNullOrWhiteSpace(command.Section) ? existing.Section : command.Section.Trim(),
            GearType = string.IsNullOrWhiteSpace(command.GearType) ? existing.GearType : command.GearType.Trim(),
            UsageContext = string.IsNullOrWhiteSpace(command.UsageContext) ? existing.UsageContext : command.UsageContext.Trim(),
            OriginCountry = command.OriginCountry == null ? existing.OriginCountry : command.OriginCountry.Trim(),
            ReleaseYear = command.ReleaseYear > 1900 ? command.ReleaseYear : existing.ReleaseYear,
            WarrantyMonths = command.WarrantyMonths > 0 ? command.WarrantyMonths : existing.WarrantyMonths,
            Tags = command.Tags ?? existing.Tags,
            Summary = string.IsNullOrWhiteSpace(command.Summary) ? existing.Summary : command.Summary.Trim(),
            EditorialNotes = string.IsNullOrWhiteSpace(command.EditorialNotes) ? existing.EditorialNotes : command.EditorialNotes.Trim(),
            BasePrice = command.BasePrice,
            StockUnits = existing.StockUnits,
            ArtworkPath = string.IsNullOrWhiteSpace(command.ArtworkPath) ? existing.ArtworkPath : command.ArtworkPath.Trim(),
            IsSpotlight = command.IsSpotlight,
            TechSpecs = command.TechSpecs ?? existing.TechSpecs
        });

        var notifiedOwners = db.SetStockWithWaitlistAlerts(command.Id, targetStock);
        var updated = db.FindInstrument(command.Id);

        if (updated != null && notifiedOwners.Count > 0)
        {
            foreach (var uid in notifiedOwners)
            {
                await hub.Clients.Group($"owner_{uid}").SendAsync("ItemBackInStock", new
                {
                    instrumentId = updated.Id,
                    title = updated.Title,
                    stock = updated.StockUnits
                }, cancellationToken);
            }
        }

        return new InstrumentMutationOutcome(true, null, updated, notifiedOwners);
    }
}
