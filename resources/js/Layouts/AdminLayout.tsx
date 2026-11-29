import { router } from '@inertiajs/react';
import { useEffect, useState, type ReactNode } from 'react';
import Header from '@/Components/layout/Header';
import Sidebar from '@/Components/layout/Sidebar';
import FlashAlerts from '@/Components/layout/FlashAlerts';
import { useSidebar } from '@/hooks/useSidebar';
import { closeIconText, initSwitcher } from '@/lib/theme';

/* Same structure as resources/views/admin/layouts/master.blade.php (+ footer, footer-scripts). */

function ScrollToTop() {
    const [visible, setVisible] = useState(false);

    useEffect(() => {
        const onScroll = () => setVisible(window.scrollY > 100);
        window.addEventListener('scroll', onScroll, { passive: true });
        return () => window.removeEventListener('scroll', onScroll);
    }, []);

    return (
        <div className="scrollToTop" style={{ display: visible ? 'flex' : 'none' }} onClick={() => window.scrollTo(0, 0)}>
            <span className="arrow">
                <i className="las la-angle-double-up" />
            </span>
        </div>
    );
}

export default function AdminLayout({ children }: { children: ReactNode }) {
    const sidebar = useSidebar();

    useEffect(initSwitcher, []);
    // Close the off-canvas menu on mobile after navigating.
    useEffect(() => router.on('navigate', sidebar.closeMobile), [sidebar.closeMobile]);

    return (
        <>
            <div className="page">
                <Header onToggleSidebar={sidebar.toggle} />
                <Sidebar />
                <div className="main-content app-content" onClick={closeIconText}>
                    <div className="container-fluid">
                        <FlashAlerts />
                        {children}
                    </div>
                </div>
                <footer className="footer mt-auto py-3 bg-white text-center">
                    <div className="container">
                        <span className="text-muted">
                            {' '}
                            Copyright © <span id="year">{new Date().getFullYear()}</span>{' '}
                            <a href="#" onClick={(e) => e.preventDefault()} className="text-dark fw-semibold">
                                Valex
                            </a>
                            . Designed with <span className="bi bi-heart-fill text-danger" /> by{' '}
                            <a href="#" onClick={(e) => e.preventDefault()}>
                                <span className="fw-semibold text-primary text-decoration-underline">Spruko</span>
                            </a>{' '}
                            All rights reserved
                        </span>
                    </div>
                </footer>
            </div>
            <ScrollToTop />
            <div id="responsive-overlay" className={sidebar.mobileOpen ? 'active' : ''} onClick={sidebar.toggle} />
        </>
    );
}
