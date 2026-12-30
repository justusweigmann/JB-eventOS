import {ReactNode, Ref, useEffect} from "react";
import {Anchor} from "@mantine/core";
import {t} from "@lingui/macro";
import {HomepageThemeSettings, Organizer} from "../../../types.ts";
import {SheetWidth} from "../../../constants/eventLayouts.ts";
import {homepageThemeStyle} from "../../../utilites/themeUtils.ts";
import {removeTransparency} from "../../../utilites/colorHelper.ts";
import {ensureHomepageFontLoaded} from "../../../utilites/fontLoader.ts";
import {getConfig} from "../../../utilites/config.ts";
import {PoweredByFooter} from "../../common/PoweredByFooter";
import {CookieSettingsLink} from "../../common/CookieSettingsLink";
import classes from "./HomepageFrame.module.scss";

interface HomepageFrameProps {
    themeSettings: HomepageThemeSettings;
    mirrorImageUrl?: string | null;
    footerSource: string;
    footerRef?: Ref<HTMLElement>;
    brandingRemoved?: boolean;
    organizer?: Organizer;
    width?: SheetWidth;
    header?: ReactNode;
    outside?: ReactNode;
    children: ReactNode;
}

export const HomepageFrame = ({themeSettings, mirrorImageUrl, footerSource, footerRef, brandingRemoved, organizer, width = 'wide', header, outside, children}: HomepageFrameProps) => {
    useEffect(() => {
        ensureHomepageFontLoaded(themeSettings.font_family);
    }, [themeSettings.font_family]);

    const mirrorImage = themeSettings.background_type === 'MIRROR_COVER_IMAGE' ? mirrorImageUrl : null;

    return (
        <main className={classes.page} style={homepageThemeStyle(themeSettings)} data-mode={themeSettings.mode} data-width={width}>
            <style>
                {`
                    body, .ssr-loader {
                        background-color: ${removeTransparency(themeSettings.background)} !important;
                    }
                `}
            </style>
            <div
                className={classes.backdrop}
                aria-hidden="true"
                data-mirror={mirrorImage ? '' : undefined}
                style={mirrorImage ? {backgroundImage: `url(${mirrorImage})`} : undefined}
            />
            {header}
            <div className={classes.shell}>
                <article className={classes.sheet}>
                    {children}
                    <HomepageFooter source={footerSource} footerRef={footerRef} brandingRemoved={brandingRemoved} organizer={organizer}/>
                </article>
            </div>
            {outside}
        </main>
    );
};

const HomepageFooter = ({source, footerRef, brandingRemoved, organizer}: { source: string, footerRef?: Ref<HTMLElement>, brandingRemoved?: boolean, organizer?: Organizer }) => (
    <footer ref={footerRef} className={classes.footer}>
        <PoweredByFooter className={classes.poweredBy} brandingRemoved={brandingRemoved}/>
        <div className={classes.footerLinks}>
            <Anchor href={getConfig('VITE_LEGAL_NOTICE_URL', `https://hi.events/legal-notice?utm_source=${source}`)} className={classes.footerLink}>
                {t`Legal Notice`}
            </Anchor>
            <Anchor
                href={organizer?.settings?.privacy_policy_url || getConfig('VITE_PRIVACY_URL', `https://hi.events/privacy-policy?utm_source=${source}`)}
                className={classes.footerLink}
            >
                {t`Privacy Policy`}
            </Anchor>
            <Anchor
                href={organizer?.settings?.terms_of_service_url || getConfig('VITE_TOS_URL', `https://hi.events/terms-of-service?utm_source=${source}`)}
                className={classes.footerLink}
            >
                {t`Terms of Service`}
            </Anchor>
            <CookieSettingsLink className={classes.footerLink}/>
        </div>
        <div className={classes.footerMeta}>
            <p className={classes.copyright}>
                &copy; {new Date().getFullYear()} {organizer?.name || ''}. {t`All rights reserved.`}
            </p>
            <p className={classes.saasDisclaimer}>
                {t`The Hi.Events App service is provided by`}{' '}
                <a href="https://justben.de" target="_blank" rel="noopener noreferrer">
                    Justus Weigmann - Digitalisierungsberatung
                </a>. {t`All rights reserved.`}
            </p>
        </div>
    </footer>
);
