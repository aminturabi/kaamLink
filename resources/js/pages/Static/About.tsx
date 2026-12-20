import { useTranslation } from '@/hooks/useTranslation';
import { StaticPage } from './StaticPage';

export default function About() {
    const { t } = useTranslation();

    return (
        <StaticPage titleKey="public.static.about_title" titleFallback="About KaamLink">
            <p>{t('public.static.about_body1', "KaamLink is Pakistan's trusted local services marketplace.")}</p>
            <p>{t('public.static.about_body2', 'Every worker in our public directory is reviewed and approved by our administration team.')}</p>
        </StaticPage>
    );
}
