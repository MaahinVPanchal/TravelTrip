import React, { createContext, useContext, useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { pageUrl, request } from './api';
import { Explore, Packing, Trip } from './Explore';
import { Bookings, Customers, EditCustomer, EditTrip, SignIn } from './Account';
import { BookingDetails, Reports } from './Operations';
import { Assistance, Membership } from './Membership';
import './style.css';

const params = new URLSearchParams(window.location.search);
const MutationContext = createContext(null);

function followRedirect({ page, ...parameters }) {
    window.location.assign(pageUrl(page, parameters));
}

function ActionForm({ action, children, ...attributes }) {
    const { csrf, reportError } = useContext(MutationContext);
    const [pending, setPending] = useState(false);
    async function submit(event) {
        event.preventDefault();
        if (pending) return;
        const body = new FormData(event.currentTarget, event.nativeEvent.submitter);
        body.set('action', action);
        body.set('csrf', csrf);
        setPending(true);
        reportError('');
        try {
            const result = await request(params, { method: 'POST', body });
            if (result.redirect) {
                followRedirect(result.redirect);
                return;
            }
            reportError(result.error || 'The request could not be saved.');
        } catch (error) {
            reportError(error.message);
        } finally {
            setPending(false);
        }
    }

    return <form {...attributes} method="post" onSubmit={submit} aria-busy={pending}>
        <fieldset disabled={pending} className="m-0 p-0 border-0">{children}</fieldset>
    </form>;
}

const screens = {
    home: Explore, surprise: Explore, package: Trip, packing: Packing,
    login: SignIn, register: SignIn, trips: Bookings, admin: Bookings,
    customers: Customers, customer: EditCustomer, edit: EditTrip, booking: BookingDetails, reports: Reports,
    assistance: Assistance, membership: Membership,
};

function App() {
    const [data, setData] = useState(null);
    const [error, setError] = useState('');
    const Screen = screens[data?.page];

    useEffect(() => {
        const controller = new AbortController();
        request(params, { signal: controller.signal }).then(result => {
            if (result.redirect) {
                followRedirect(result.redirect);
            } else {
                setData(result);
                setError(result.error || '');
            }
        }).catch(failure => {
            if (failure.name !== 'AbortError') setError(failure.message);
        });
        return () => controller.abort();
    }, []);

    useEffect(() => {
        if (data && window.location.hash === '#packages') {
            document.getElementById('packages')?.scrollIntoView();
        }
    }, [data]);

    const user = data?.user;
    const role = user?.role;
    const links = [['home', 'Explore'], ['surprise', 'Surprise Destination'], ['membership', 'Membership']];
    if (role === 'customer') links.push(['trips', 'My bookings'], ['assistance', 'Agent assistance']);
    if (role === 'admin') links.push(['admin', 'Admin'], ['assistance', 'Travel agents']);
    if (role === 'agent') links.push(['assistance', 'Assigned requests']);
    const activePage = {
        package: 'home', packing: 'home', checkout: 'membership', customers: 'admin',
        customer: 'admin', edit: 'admin', reports: 'admin',
        booking: { admin: 'admin', agent: 'assistance', customer: 'trips' }[role],
    }[data?.page] || data?.page;
    const accountLabel = { admin: 'Administrator', agent: 'Travel agent' }[role] ||
        (user?.proExpiry ? 'Pro member' : 'Standard member');
    return <MutationContext.Provider value={{ csrf: data?.csrf, reportError: setError }}>
        <header className="site-header">
            <nav className="container site-nav" aria-label="Main navigation">
                <a className="brand" href={pageUrl('home')}>TravelTrip<span>.</span></a>
                <ul className="site-nav-links">
                    {links.map(([target, label]) => <li key={target}><a href={pageUrl(target)} aria-current={activePage === target ? 'page' : undefined}>
                        {label}{target === 'surprise' && user?.surpriseCount > 0 &&
                            <span className="surprise-count" aria-label={`${user.surpriseCount} unclaimed rewards`}>{user.surpriseCount}</span>}
                    </a></li>)}
                </ul>
                {user ? <details className="site-account">
                    <summary><span className="site-account-name">{user.name}</span><span className="site-account-tier">{accountLabel}</span></summary>
                    <div className="site-account-panel">
                        <p className="mb-2 text-break">{user.email}</p>
                        <ActionForm action="logout"><button className="btn btn-sm btn-outline-dark">Sign out</button></ActionForm>
                    </div>
                </details> : <a className="btn btn-sm btn-primary site-sign-in" href={pageUrl('login')}>Sign in</a>}
            </nav>
        </header>
        <main>
            {user?.surpriseCount > 0 && data?.page !== 'surprise' && <div className="container pt-3">
                <aside className="surprise-notice">
                    <strong>{user.surpriseCount === 1 ? 'A complimentary trip is waiting' : 'You have complimentary trips to claim'}</strong>
                    <a href={pageUrl('surprise')}>Open Surprise Destination</a>
                </aside>
            </div>}
            {(error || data?.flash) && <div className="container pt-3">
                {error && <div className="alert alert-danger" role="alert">{error}</div>}
                {data?.flash && <div className="alert alert-success" role="status">{data.flash}</div>}
            </div>}
            {Screen ? <Screen data={data} params={params} ActionForm={ActionForm} /> :
                data?.page === 'database' ? <section className="container section-space">
                    <h1>Database setup</h1><p>Start MySQL, import schema.sql, and check config.local.php.</p>
                </section> : data ? <section className="container section-space">
                    <h1>Page unavailable</h1><a href={pageUrl('home')}>Back to exploring</a>
                </section> : !error && <p className="container section-space" role="status">Loading TravelTrip…</p>}
        </main>
        <footer className="site-footer mt-auto">
            <div className="container py-4 d-flex flex-wrap justify-content-between gap-3 align-items-center">
                <a className="brand" href={pageUrl('home')}>TravelTrip<span>.</span></a>
                <div className="d-flex flex-wrap gap-3">
                    <a href={pageUrl('home')}>Explore trips</a>
                    <a href={pageUrl('surprise')}>Surprise Destination</a>
                </div>
            </div>
        </footer>
    </MutationContext.Provider>;
}

createRoot(document.getElementById('root')).render(<App />);
