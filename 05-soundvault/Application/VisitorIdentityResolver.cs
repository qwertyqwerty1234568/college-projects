using System.Security.Claims;
using SoundVault.Web.Domain;

namespace SoundVault.Web.Application;

public static class VisitorIdentityResolver
{
    public const string VisitorCookieName = "sv_visitor_token";

    // возвращает id залогиненного юзера, либо генерит временный ключ в куки для гостя
    public static string ResolveOwnerKey(HttpContext ctx)
    {
        if (ctx.User.Identity?.IsAuthenticated == true)
        {
            var id = ctx.User.FindFirstValue(ClaimTypes.NameIdentifier);
            if (!string.IsNullOrEmpty(id)) return id;
        }

        if (ctx.Request.Cookies.TryGetValue(VisitorCookieName, out var token) && !string.IsNullOrWhiteSpace(token))
        {
            return token;
        }

        if (ctx.Items.TryGetValue(VisitorCookieName, out var cached) && cached is string s)
        {
            return s;
        }

        var generated = $"guest-{Guid.NewGuid():N}";
        ctx.Items[VisitorCookieName] = generated;
        ctx.Response.Cookies.Append(VisitorCookieName, generated, new CookieOptions
        {
            HttpOnly = true,
            IsEssential = true,
            SameSite = SameSiteMode.Lax,
            Expires = DateTimeOffset.UtcNow.AddDays(30)
        });
        return generated;
    }

    public static string ReadOwnerKeyReadOnly(HttpContext ctx)
    {
        if (ctx.User.Identity?.IsAuthenticated == true)
        {
            var id = ctx.User.FindFirstValue(ClaimTypes.NameIdentifier);
            if (!string.IsNullOrEmpty(id)) return id;
        }

        if (ctx.Request.Cookies.TryGetValue(VisitorCookieName, out var token) && !string.IsNullOrWhiteSpace(token))
        {
            return token;
        }

        return ctx.Items.TryGetValue(VisitorCookieName, out var cached) && cached is string s
            ? s
            : string.Empty;
    }

    public static string ResolveDisplayName(HttpContext ctx)
    {
        if (ctx.User.Identity?.IsAuthenticated == true)
        {
            return ctx.User.FindFirstValue(ClaimTypes.Name) ?? "Клиент";
        }
        return "Гость";
    }

    public static string ResolveRole(HttpContext ctx)
    {
        if (ctx.User.Identity?.IsAuthenticated == true)
        {
            return ctx.User.FindFirstValue(ClaimTypes.Role) ?? VaultRoles.Member;
        }
        return VaultRoles.Member;
    }

    public static bool IsStaff(ClaimsPrincipal user) =>
        user.IsInRole(VaultRoles.Director) || user.IsInRole(VaultRoles.Curator);
}
