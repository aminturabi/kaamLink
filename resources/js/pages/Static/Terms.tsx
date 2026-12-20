import { useTranslation } from '@/hooks/useTranslation';
import { StaticPage } from './StaticPage';

export default function Terms() {
    const { t } = useTranslation();

    return (
        <StaticPage titleKey="public.static.terms_title" titleFallback="Terms & Conditions">
            <p>{t('public.static.terms_body1', 'KaamLink is a marketplace that connects customers with skilled workers.')}</p>
            <p>{t('public.static.terms_body2', 'Only workers approved by our administration appear in the public directory.')}</p>
            <p>{t('public.static.terms_body3', 'Service payments are handled directly between the customer and the worker.')}</p>
        </StaticPage>
    );
}
