import { useTranslation } from '@/hooks/useTranslation';
import { StaticPage } from './StaticPage';

export default function Contact() {
    const { t } = useTranslation();

    return (
        <StaticPage titleKey="public.static.contact_title" titleFallback="Contact Us">
            <p>{t('public.static.contact_body', 'There is no public support phone number or email yet.')}</p>
        </StaticPage>
    );
}
