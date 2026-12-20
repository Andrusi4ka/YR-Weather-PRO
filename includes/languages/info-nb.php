<?php
/**
 * The Info tab in Norwegian (I18N).
 */

if (!defined('ABSPATH')) exit;

return [
    'header_title' => 'YR Weather Pro',
    'header_intro' => 'Pluginen bruker offisielle værdata fra MET Norway, kombinerer dem med lokale SVG-ikoner og mallogikk, og viser værwidgeter via shortcodes. Denne siden oppsummerer API-er, databasebruk, krav, funksjoner, maltyper og viktige merknader.',
    'sections' => [
        [
            'title' => 'Hvor pluginen henter data',
            'items' => [
                '<strong>Værvarsel:</strong> offisielt MET Norway-endepunkt <code>{forecast_api}</code>.',
                '<strong>Forholdet til YR:</strong> dette er den samme prognoseplattformen som brukes av <code>yr.no</code>.',
                '<strong>Bysøk:</strong> Open-Meteo geokodingsendepunkt <code>{geocoding_api}</code> brukes bare til å finne koordinater etter bynavn.',
                '<strong>Ikoner:</strong> både værikoner og detaljikoner lagres lokalt i pluginpakken.',
            ],
        ],
        [
            'title' => 'Databasebruk',
            'items' => [
                'Pluginen <strong>oppretter ikke nye egendefinerte databasetabeller</strong>.',
                'Pluginen <strong>legger ikke til nye SQL-kolonner</strong> i WordPress-databasen.',
                'Værwidgeter lagres som custom post type-poster i <code>wp_posts</code>.',
                'Innstillinger per widget lagres i <code>wp_postmeta</code> under metanøkkelen <code>_yrwp</code>.',
                'Globale plugininnstillinger lagres i <code>wp_options</code> under option-nøkkelen <code>yrwp_options</code>, rollenes rettigheter under <code>yrwp_roles</code>.',
                'Bufrede værsvar lagres via WordPress transients, som vanligvis betyr ekstra rader i <code>wp_options</code> som <code>yrwp_cache_*</code>.',
            ],
        ],
        [
            'title' => 'Viktige API-regler',
            'items' => [
                'MET Norway forventer en gyldig <strong>User-Agent</strong> som identifiserer nettstedet eller applikasjonen din.',
                'Pluginen har et eget kontaktfelt for e-post i <strong>Innstillinger</strong>.',
                'Det anbefales sterkt å bruke en ekte kontakt-e-post for samsvar og support.',
                'Værsvar bufres med WordPress transients for å redusere gjentatt API-trafikk.',
            ],
        ],
        [
            'title' => 'Varselperioder',
            'items' => [
                '<strong>Nåværende vær</strong>',
                '<strong>I dag</strong>',
                '<strong>7 dager</strong>',
                '<strong>9 dager</strong>',
            ],
            'description' => 'Hver periode kan bruke sin egen maltype.',
        ],
        [
            'title' => 'Maltyper',
            'items' => [
                '<strong>Standard:</strong> ferdig standardoppsett.',
                '<strong>Kompakt:</strong> redusert oppsett for mindre blokker.',
                '<strong>Manuell:</strong> egendefinerte HTML-maler med plassholdere.',
                '<strong>JSON:</strong> strukturert rådata for integrasjoner eller feilsøking.',
            ],
        ],
        [
            'title' => 'Funksjoner i manuelle maler',
            'items' => [
                'Redigerbare HTML-maler direkte i adminområdet.',
                'Lister over plassholdere for alle støttede manuelle malmoduser.',
                'Et klikk på en plassholder setter den inn i malen.',
                'Valgfri visning av måleenheter for formaterte manuelle plassholdere.',
                'Separate blokkmaler for gjentatte time- og dagselementer.',
            ],
        ],
        [
            'title' => 'Ikoner',
            'items' => [
                'Værikoner knyttes til MET-verdier fra <code>symbol_code</code>.',
                'Detaljikoner finnes for temperatur, vind, luftfuktighet, trykk, nedbør og skydekke.',
                'Ikonene lastes fra lokale pluginressurser, ikke fra et eksternt CDN.',
            ],
            'description' => 'Grunnsti for ressurser: <code>{icons_path}</code>',
        ],
        [
            'title' => 'Lokasjonsmoduser',
            'items' => [
                '<strong>Manuelle koordinater</strong> for eksakte faste punkter.',
                '<strong>Bysøk</strong> for raskt oppslag av koordinater.',
                '<strong>Besøksgeolokasjon</strong> via nettlesertillatelse og pluginens REST-flyt.',
            ],
        ],
        [
            'title' => 'Viktige pluginmuligheter',
            'items' => [
                'Opprett flere widgetinstanser og konfigurer hver av dem separat.',
                'Bruk shortcode-utdata med <code>[yr_weather id="123"]</code>.',
                'Bruk egendefinert CSS per widget.',
                'Bruk innebygde maler eller helt manuelle oppsett.',
                'Velg oppdateringsintervaller for bufrede værdata.',
                'Vis lokaliserte etiketter og værtekster fra pluginlogikken.',
            ],
        ],
        [
            'title' => 'Beste praksis',
            'items' => [
                'Fyll alltid inn User-Agent-e-post før produksjonsbruk.',
                'Ikke sett kortere oppdateringsintervall enn du faktisk trenger.',
                'Hold egendefinert CSS innenfor widgetklasser for å unngå utilsiktet global styling.',
                'Husk at manuelle maler bare renderer plassholdere og ikke utfører PHP.',
                'Besøksgeolokasjon avhenger av nettlesertillatelse og enhetsstøtte.',
            ],
        ],
    ],
];
