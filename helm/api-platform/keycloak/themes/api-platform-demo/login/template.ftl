<#macro registrationLayout bodyClass="" displayInfo=false displayMessage=true displayRequiredFields=false>
<!DOCTYPE html>
<html lang="<#if locale??>${locale.currentLanguageTag!'en'}<#else>en</#if>">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta name="robots" content="noindex, nofollow">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <#if properties.meta?has_content>
        <#list properties.meta?split(' ') as meta>
            <meta name="${meta?split('==')[0]}" content="${meta?split('==')[1]}"/>
        </#list>
    </#if>

    <title>${msg("loginTitle",(realm.displayName!''))}</title>

    <link rel="icon" href="${url.resourcesPath}/img/favicon.ico" />

    <#if properties.stylesCommon?has_content>
        <#list properties.stylesCommon?split(' ') as style>
            <link href="${url.resourcesCommonPath}/${style}" rel="stylesheet" />
        </#list>
    </#if>

    <#if properties.styles?has_content>
        <#list properties.styles?split(' ') as style>
            <link href="${url.resourcesPath}/${style}" rel="stylesheet" />
        </#list>
    </#if>

    <!-- Google Fonts - Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <#if properties.scripts?has_content>
        <#list properties.scripts?split(' ') as script>
            <script src="${url.resourcesPath}/${script}" type="text/javascript"></script>
        </#list>
    </#if>
</head>

<body>
    <div id="kc-container">
        <!-- Logo section above card -->
        <div class="kc-logo-section">
            <div class="kc-logo-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="20" x2="18" y2="10"></line>
                    <line x1="12" y1="20" x2="12" y2="4"></line>
                    <line x1="6" y1="20" x2="6" y2="14"></line>
                </svg>
            </div>
            <div class="kc-logo-title">Campaign Manager</div>
            <div class="kc-logo-subtitle">Connectez-vous a votre espace editeur</div>
        </div>

        <!-- Card with blue top bar -->
        <div id="kc-content">
            <div class="kc-card-bar"></div>
            <div id="kc-content-wrapper">
                <!-- Header -->
                <div id="kc-header-wrapper">
                    <#nested "header">
                </div>

                <!-- Alert Messages -->
                <#if displayMessage && message?has_content && (message.type != 'warning' || !isAppInitiatedAction??)>
                    <div class="alert alert-${message.type}">
                        <#if message.type = 'success'><span>&#10003;</span></#if>
                        <#if message.type = 'warning'><span>&#9888;</span></#if>
                        <#if message.type = 'error'><span>&#10007;</span></#if>
                        <#if message.type = 'info'><span>&#8505;</span></#if>
                        <span class="kc-feedback-text">${kcSanitize(message.summary)?no_esc}</span>
                    </div>
                </#if>

                <!-- Main Form Content -->
                <div id="kc-form">
                    <div id="kc-form-wrapper">
                        <#nested "form">
                    </div>
                </div>

                <!-- Social Providers -->
                <#if realm.password && social.providers??>
                    <#nested "socialProviders">
                </#if>

                <!-- Info Section -->
                <#if displayInfo>
                    <div id="kc-info">
                        <#nested "info">
                    </div>
                </#if>

            </div>
        </div>

        <!-- Footer -->
        <div class="kc-footer">
            Propulse par <a href="#">Endurance Labs</a>
        </div>
    </div>
</body>
</html>
</#macro>
