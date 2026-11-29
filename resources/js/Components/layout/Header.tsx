import { Link, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { useAuth } from '@/hooks/useAuth';
import { toggleTheme } from '@/lib/theme';

/* Markup ported 1:1 from resources/views/admin/layouts/main-header.blade.php. */

const HeaderLogo = ({ className, fill, text, bg, size, w }: { className: string; fill: string; text: string; bg: string; size: number; w: number }) => (
    <svg className={className} width={w} height="40" viewBox={`0 0 ${w} 40`} xmlns="http://www.w3.org/2000/svg">
        <rect width={w} height="40" fill={bg} rx="4" />
        <text x={w / 2} y="25" fontFamily="Arial, sans-serif" fontSize={size} fontWeight="bold" fill={fill} textAnchor="middle">
            {text}
        </text>
    </svg>
);

function EmptyDropdown({ kind, title, empty, count }: { kind: 'messages'; title: string; empty: string; count: string }) {
    return (
        <div className="main-header-dropdown dropdown-menu dropdown-menu-end main-header-message" data-popper-placement="none">
            <div className="menu-header-content bg-primary text-fixed-white">
                <div className="d-flex align-items-center justify-content-between">
                    <h6 className="mb-0 fs-15 fw-semibold text-fixed-white">{title}</h6>
                    <span className="badge rounded-pill bg-warning pt-1 text-fixed-black">تحديد الكل كمقروء</span>
                </div>
                <p className="dropdown-title-text subtext mb-0 text-fixed-white op-6 pb-0 fs-12 ">{count}</p>
            </div>
            <div>
                <hr className="dropdown-divider" />
            </div>
            <ul className="list-unstyled mb-0" id={kind === 'messages' ? 'header-cart-items-scroll' : 'header-notification-scroll'}>
                <li className="dropdown-item text-center py-3">
                    <p className="text-muted mb-0">{empty}</p>
                </li>
            </ul>
            <div className="text-center dropdown-footer">
                <a href="#" onClick={(e) => e.preventDefault()} className="text-primary fs-13">
                    عرض الكل
                </a>
            </div>
        </div>
    );
}

/** Same markup as the notifications dropdown, listing WhatsApp chats waiting for a staff member. */
function NotificationsDropdown({ waiting }: { waiting: number }) {
    return (
        <div className="main-header-dropdown dropdown-menu dropdown-menu-end main-header-message" data-popper-placement="none">
            <div className="menu-header-content bg-primary text-fixed-white">
                <div className="d-flex align-items-center justify-content-between">
                    <h6 className="mb-0 fs-15 fw-semibold text-fixed-white">الإشعارات</h6>
                </div>
                <p className="dropdown-title-text subtext mb-0 text-fixed-white op-6 pb-0 fs-12 ">لديك {waiting} إشعارات جديدة</p>
            </div>
            <div>
                <hr className="dropdown-divider" />
            </div>
            <ul className="list-unstyled mb-0" id="header-notification-scroll">
                {waiting > 0 ? (
                    <li className="dropdown-item">
                        <Link href={route('admin.whatsapp-chats.inbox', { filter: 'handoff' })} className="d-flex align-items-center gap-2 text-reset">
                            <span className="avatar avatar-sm bg-warning-transparent rounded-circle">
                                <i className="ri-customer-service-2-line fs-18 text-warning" />
                            </span>
                            <span>
                                <strong className="d-block">{waiting} محادثة واتساب تنتظر موظفاً</strong>
                                <span className="fs-12 text-muted">طلب العميل التحدث مع الفريق</span>
                            </span>
                        </Link>
                    </li>
                ) : (
                    <li className="dropdown-item text-center py-3">
                        <p className="text-muted mb-0">لا توجد إشعارات جديدة</p>
                    </li>
                )}
            </ul>
            <div className="text-center dropdown-footer">
                <Link href={route('admin.whatsapp-chats.index')} className="text-primary fs-13">
                    عرض الكل
                </Link>
            </div>
        </div>
    );
}

export default function Header({ onToggleSidebar }: { onToggleSidebar: () => void }) {
    const { user } = useAuth();
    const waiting = usePage().props.awaitingHuman ?? 0;
    const [fullscreen, setFullscreen] = useState(false);

    useEffect(() => {
        const sync = () => setFullscreen(!!document.fullscreenElement);
        document.addEventListener('fullscreenchange', sync);
        return () => document.removeEventListener('fullscreenchange', sync);
    }, []);

    const toggleFullscreen = () => (document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen());

    return (
        <header className="app-header">
            <div className="main-header-container container-fluid">
                <div className="header-content-left">
                    <div className="header-element">
                        <div className="horizontal-logo">
                            <Link href={route('admin.dashboard')} className="header-logo">
                                <HeaderLogo className="desktop-logo" w={120} size={16} text="لوحة التحكم" bg="#4f46e5" fill="white" />
                                <HeaderLogo className="toggle-logo" w={40} size={12} text="LD" bg="#4f46e5" fill="white" />
                                <HeaderLogo className="desktop-white" w={120} size={16} text="لوحة التحكم" bg="#ffffff" fill="#1f2937" />
                                <HeaderLogo className="toggle-white" w={40} size={12} text="LD" bg="#ffffff" fill="#1f2937" />
                            </Link>
                        </div>
                    </div>

                    <div className="header-element">
                        <a aria-label="Hide Sidebar" className="sidemenu-toggle header-link animated-arrow hor-toggle horizontal-navtoggle" href="#" onClick={(e) => (e.preventDefault(), onToggleSidebar())}>
                            <i className="header-icon fe fe-align-left" />
                        </a>
                        <div className="main-header-center d-none d-lg-block">
                            <input className="form-control" placeholder="إكتب للبحث..." type="search" />
                            <button className="btn">
                                <i className="fa fa-search d-none d-md-block" />
                            </button>
                        </div>
                    </div>
                </div>

                <div className="header-content-right">
                    <div className="header-element Search-element d-block d-lg-none">
                        <a href="#" className="header-link dropdown-toggle" data-bs-auto-close="outside" data-bs-toggle="dropdown">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" className="header-link-icon">
                                <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z" />
                            </svg>
                        </a>
                        <ul className="main-header-dropdown dropdown-menu dropdown-menu-end Search-element-dropdown" data-popper-placement="none">
                            <li>
                                <div className="input-group w-100 p-2">
                                    <input type="text" className="form-control" placeholder="Search...." />
                                    <div className="btn btn-primary">
                                        <i className="fa fa-search" aria-hidden="true" />
                                    </div>
                                </div>
                            </li>
                        </ul>
                    </div>

                    <div className="header-element header-theme-mode">
                        <a href="#" className="header-link layout-setting" onClick={(e) => (e.preventDefault(), toggleTheme())}>
                            <span className="light-layout">
                                <svg xmlns="http://www.w3.org/2000/svg" className="header-link-icon" height="24" viewBox="0 -960 960 960" width="24">
                                    <path d="M480-120q-150 0-255-105T120-480q0-150 105-255t255-105q14 0 27.5 1t26.5 3q-41 29-65.5 75.5T444-660q0 90 63 153t153 63q55 0 101-24.5t75-65.5q2 13 3 26.5t1 27.5q0 150-105 255T480-120Zm0-80q88 0 158-48.5T740-375q-20 5-40 8t-40 3q-123 0-209.5-86.5T364-660q0-20 3-40t8-40q-78 32-126.5 102T200-480q0 116 82 198t198 82Zm-10-270Z" />
                                </svg>
                            </span>
                            <span className="dark-layout">
                                <svg xmlns="http://www.w3.org/2000/svg" className="header-link-icon" fill="currentColor" height="24" viewBox="0 -960 960 960" width="24">
                                    <path d="M480-360q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35Zm0 80q-83 0-141.5-58.5T280-480q0-83 58.5-141.5T480-680q83 0 141.5 58.5T680-480q0 83-58.5 141.5T480-280ZM200-440H40v-80h160v80Zm720 0H760v-80h160v80Zm0-320v-160h80v160h-80Zm0 720v-160h80v160h-80ZM256-650l-101-97 57-59 96 100-52 56Zm492 496-97-101 53-55 101 97-57 59Zm-98-550 97-101 59 57-100 96-56-52ZM154-212l101-97 55 53-97 101-59-57Zm326-268Z" />
                                </svg>
                            </span>
                        </a>
                    </div>

                    <div className="header-element messages-dropdown">
                        <a href="#" className="header-link dropdown-toggle" data-bs-auto-close="outside" data-bs-toggle="dropdown">
                            <svg xmlns="http://www.w3.org/2000/svg" className="header-link-icon" height="24px" viewBox="0 0 24 24" width="24px" fill="currentColor">
                                <path d="M0 0h24v24H0V0z" fill="none" />
                                <path d="M22 6c0-1.1-.9-2-2-2H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6zm-2 0l-8 5-8-5h16zm0 12H4V8l8 5 8-5v10z" />
                            </svg>
                            <span className="pulse-danger" />
                        </a>
                        <EmptyDropdown kind="messages" title="الرسائل" count="لديك 0 رسائل جديدة" empty="لا توجد رسائل جديدة" />
                    </div>

                    <div className="header-element notifications-dropdown main-header-notification">
                        <a href="#" className="header-link dropdown-toggle" data-bs-toggle="dropdown" data-bs-auto-close="outside" id="messageDropdown" aria-expanded="false">
                            <svg xmlns="http://www.w3.org/2000/svg" className="header-link-icon" height="24px" viewBox="0 0 24 24" width="24px" fill="currentColor">
                                <path d="M0 0h24v24H0V0z" fill="none" />
                                <path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6v-5c0-3.07-1.63-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.64 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2zm-2 1H8v-6c0-2.48 1.51-4.5 4-4.5s4 2.02 4 4.5v6z" />
                            </svg>
                            <span className={waiting > 0 ? 'pulse-danger' : 'pulse-success'} />
                        </a>
                        <NotificationsDropdown waiting={waiting} />
                    </div>

                    <div className="header-element header-fullscreen">
                        <a onClick={(e) => (e.preventDefault(), void toggleFullscreen())} href="#" className="header-link">
                            <svg xmlns="http://www.w3.org/2000/svg" className={`full-screen-open full-screen-icon header-link-icon${fullscreen ? ' d-none' : ''}`} height="24px" viewBox="0 0 24 24" width="24px" fill="currentColor">
                                <path d="M0 0h24v24H0V0z" fill="none" />
                                <path d="M7 14H5v5h5v-2H7v-3zm-2-4h2V7h3V5H5v5zm12 7h-3v2h5v-5h-2v3zM14 5v2h3v3h2V5h-5z" />
                            </svg>
                            <svg xmlns="http://www.w3.org/2000/svg" className={`full-screen-close full-screen-icon header-link-icon${fullscreen ? ' d-block' : ' d-none'}`} fill="currentColor" height="24" viewBox="0 -960 960 960" width="24">
                                <path d="M320-200v-120H200v-80h200v200h-80Zm240 0v-200h200v80H640v120h-80ZM200-560v-80h120v-120h80v200H200Zm360 0v-200h80v120h120v80H560Z" />
                            </svg>
                        </a>
                    </div>

                    <div className="header-element header-sidebar">
                        <a href="#" className="header-link" data-bs-toggle="offcanvas" data-bs-target="#header-sidebar">
                            <svg xmlns="http://www.w3.org/2000/svg" className="header-link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                                <line x1="3" y1="12" x2="21" y2="12" />
                                <line x1="3" y1="6" x2="21" y2="6" />
                                <line x1="3" y1="18" x2="21" y2="18" />
                            </svg>
                        </a>
                    </div>

                    {user && (
                        <div className="header-element headerProfile-dropdown">
                            <a href="#" className="header-link dropdown-toggle" id="mainHeaderProfile" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                                {user.photo_url ? (
                                    <img src={user.photo_url} alt="صورة المستخدم" width="37" height="37" className="rounded-circle" />
                                ) : (
                                    <svg width="37" height="37" viewBox="0 0 37 37" xmlns="http://www.w3.org/2000/svg" className="rounded-circle">
                                        <circle cx="18.5" cy="18.5" r="18.5" fill="#4f46e5" />
                                        <text x="18.5" y="24" fontFamily="Arial, sans-serif" fontSize="14" fontWeight="bold" fill="white" textAnchor="middle">
                                            {user.name.charAt(0).toUpperCase()}
                                        </text>
                                    </svg>
                                )}
                            </a>
                            <ul className="main-header-dropdown dropdown-menu pt-0 header-profile-dropdown dropdown-menu-end main-profile-menu" aria-labelledby="mainHeaderProfile">
                                <li>
                                    <div className="main-header-profile bg-primary menu-header-content text-fixed-white">
                                        <div className="my-auto">
                                            <h6 className="mb-0 lh-1 text-fixed-white">{user.name}</h6>
                                            <span className="fs-11 op-7 lh-1">{user.email}</span>
                                            {user.username && (
                                                <>
                                                    <br />
                                                    <span className="fs-11 op-7 lh-1">@{user.username}</span>
                                                </>
                                            )}
                                        </div>
                                    </div>
                                </li>
                                <li>
                                    <Link className="dropdown-item d-flex" href={route('profile.edit')}>
                                        <i className="bx bx-user-circle fs-18 me-2 op-7" />
                                        الملف الشخصي
                                    </Link>
                                </li>
                                <li>
                                    <Link className="dropdown-item d-flex border-block-end" href={route('profile.edit')}>
                                        <i className="bx bx-cog fs-18 me-2 op-7" />
                                        عرض الملف الشخصي
                                    </Link>
                                </li>
                                <li>
                                    <Link className="dropdown-item d-flex" href={route('logout')} method="post" as="button">
                                        <i className="bx bx-log-out fs-18 me-2 op-7" />
                                        تسجيل الخروج
                                    </Link>
                                </li>
                            </ul>
                        </div>
                    )}

                    <div className="header-element">
                        <a href="#" className="header-link switcher-icon" data-bs-toggle="offcanvas" data-bs-target="#switcher-canvas">
                            <svg xmlns="http://www.w3.org/2000/svg" className="header-link-icon" width="24" height="24" viewBox="0 0 24 24">
                                <path d="M12 16c2.206 0 4-1.794 4-4s-1.794-4-4-4-4 1.794-4 4 1.794 4 4 4zm0-6c1.084 0 2 .916 2 2s-.916 2-2 2-2-.916-2-2 .916-2 2-2z" />
                                <path d="m2.845 16.136 1 1.73c.531.917 1.809 1.261 2.73.73l.529-.306A8.1 8.1 0 0 0 9 19.402V20c0 1.103.897 2 2 2h2c1.103 0 2-.897 2-2v-.598a8.132 8.132 0 0 0 1.896-1.111l.529.306c.923.53 2.198.188 2.731-.731l.999-1.729a2.001 2.001 0 0 0-.731-2.732l-.505-.292a7.718 7.718 0 0 0 0-2.224l.505-.292a2.002 2.002 0 0 0 .731-2.732l-.999-1.729c-.531-.92-1.808-1.265-2.731-.732l-.529.306A8.1 8.1 0 0 0 15 4.598V4c0-1.103-.897-2-2-2h-2c-1.103 0-2 .897-2 2v.598a8.132 8.132 0 0 0-1.896 1.111l-.529-.306c-.924-.531-2.2-.187-2.731.732l-.999 1.729a2.001 2.001 0 0 0 .731 2.732l.505.292a7.683 7.683 0 0 0 0 2.223l-.505.292a2.003 2.003 0 0 0-.731 2.733zm3.326-2.758A5.703 5.703 0 0 1 6 12c0-.462.058-.926.17-1.378a.999.999 0 0 0-.47-1.108l-1.123-.65.998-1.729 1.145.662a.997.997 0 0 0 1.188-.142 6.071 6.071 0 0 1 2.384-1.399A1 1 0 0 0 11 5.3V4h2v1.3a1 1 0 0 0 .708.956 6.083 6.083 0 0 1 2.384 1.399.999.999 0 0 0 1.188.142l1.144-.661 1 1.729-1.124.649a1 1 0 0 0-.47 1.108c.112.452.17.916.17 1.378 0 .461-.058.925-.171 1.378a1 1 0 0 0 .471 1.108l1.123.649-.998 1.729-1.145-.661a.996.996 0 0 0-1.188.142 6.071 6.071 0 0 1-2.384 1.399A1 1 0 0 0 13 18.7l.002 1.3H11v-1.3a1 1 0 0 0-.708-.956 6.083 6.083 0 0 1-2.384-1.399.992.992 0 0 0-1.188-.141l-1.144.662-1-1.729 1.124-.651a1 1 0 0 0 .471-1.108z" />
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </header>
    );
}
