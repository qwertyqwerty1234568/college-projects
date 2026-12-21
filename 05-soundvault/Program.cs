using Microsoft.AspNetCore.Authentication.Cookies;
using SoundVault.Web.Application;
using SoundVault.Web.Application.Cqrs;
using SoundVault.Web.Domain;
using SoundVault.Web.Hubs;
using SoundVault.Web.Infrastructure;

var builder = WebApplication.CreateBuilder(args);

builder.Services.AddControllersWithViews();
builder.Services.AddRazorPages();
builder.Services.AddResponseCompression(opts => opts.EnableForHttps = true);

// для fetch-запросов токен антиподделки передаем через свой заголовок
builder.Services.AddAntiforgery(opts =>
{
    opts.HeaderName = "X-Vault-Token";
});

builder.Services.AddSignalR();

builder.Services.AddAuthentication(CookieAuthenticationDefaults.AuthenticationScheme)
    .AddCookie(opts =>
    {
        opts.LoginPath = "/Account/SignIn";
        opts.LogoutPath = "/Account/SignOut";
        opts.AccessDeniedPath = "/Account/SignIn";
        opts.Cookie.Name = "sv_auth_session";
        opts.Cookie.HttpOnly = true;
        opts.Cookie.SameSite = SameSiteMode.Lax;
        opts.Cookie.SecurePolicy = CookieSecurePolicy.SameAsRequest;
        opts.ExpireTimeSpan = TimeSpan.FromDays(14);
        opts.SlidingExpiration = true;
    });

builder.Services.AddAuthorization();

// храним данные в памяти как синглтон, чтобы состояние переживало между запросами
builder.Services.AddSingleton<IVaultDatabase, MemoryVaultDatabase>();
builder.Services.AddScoped<CatalogService>();
builder.Services.AddScoped<BagCheckoutService>();
builder.Services.AddScoped<EngagementService>();
builder.Services.AddScoped<SupportDeskService>();
builder.Services.AddScoped<AccountAccessService>();

builder.Services.AddScoped<ICommandHandler<CreateOrderCommand, OrderCreationOutcome>, CreateOrderCommandHandler>();
builder.Services.AddScoped<ICommandHandler<UpdateInstrumentCommand, InstrumentMutationOutcome>, UpdateInstrumentCommandHandler>();
builder.Services.AddScoped<IQueryHandler<ListShowcaseQuery, ShowcaseListResultDto>, ListShowcaseQueryHandler>();
builder.Services.AddScoped<IQueryHandler<GetOrderDetailsQuery, OrderDetailsDto?>, GetOrderDetailsQueryHandler>();

var app = builder.Build();

if (!app.Environment.IsDevelopment())
{
    app.UseExceptionHandler("/Error");
    app.UseHsts();
}

app.Use(async (ctx, next) =>
{
    ctx.Response.Headers.Append("X-Frame-Options", "DENY");
    ctx.Response.Headers.Append("X-Content-Type-Options", "nosniff");
    ctx.Response.Headers.Append("Referrer-Policy", "strict-origin-when-cross-origin");
    await next();
});

app.UseHttpsRedirection();
app.UseResponseCompression();
app.UseStaticFiles(new StaticFileOptions
{
    OnPrepareResponse = ctx =>
    {
        ctx.Context.Response.Headers.CacheControl = "public,max-age=604800";
    }
});

app.UseRouting();

app.UseAuthentication();
app.UseAuthorization();

// неавторизованным сразу выдаем гостевой токен в куки, чтобы работали корзина и лайки
app.Use(async (ctx, next) =>
{
    if (ctx.User.Identity?.IsAuthenticated != true &&
        !ctx.Request.Path.StartsWithSegments("/assets") &&
        !ctx.Request.Path.StartsWithSegments("/css") &&
        !ctx.Request.Path.StartsWithSegments("/js"))
    {
        VisitorIdentityResolver.ResolveOwnerKey(ctx);
    }
    await next();
});

app.MapHub<LoungeHub>("/lounge-hub");
app.MapControllers();
app.MapDefaultControllerRoute();
app.MapRazorPages();

app.Run();
