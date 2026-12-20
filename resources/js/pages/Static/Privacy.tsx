import { useTranslation } from '@/hooks/useTranslation';
import { StaticPage } from './StaticPage';

export default function Privacy() {
    const { t } = useTranslation();

    return (
        <StaticPage titleKey="public.static.privacy_title" titleFallback="Privacy Policy">
            <p>{t('public.static.privacy_body1', 'KaamLink collects only the information needed to run the marketplace.')}</p>
            <p>{t('public.static.privacy_body2', 'Phone numbers, email addresses, and identity documents are private by default.')}</p>
            <p>{t('public.static.privacy_body3', 'We never sell your personal information.')}</p>
        </StaticPage>
    );
}
