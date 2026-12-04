import React, { createContext, useContext, useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { pageUrl, request } from './api';
import { Explore, Packing, Trip } from './Explore';
import { Bookings, Customers, EditCustomer, EditTrip, SignIn } from './Account';
import { BookingDetails, Reports } from './Operations';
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
    return <MutationContext.Provider value={{ csrf: data?.csrf, reportError: setError }}>
        <header className="site-header">
            <nav className="container d-flex align-items-center justify-content-between py-3 gap-3 flex-wrap" aria-label="Main navigation">
                <a className="brand" href={pageUrl('home')}>TravelTrip<span>.</span></a>
                <div className="nav-links d-flex gap-3 gap-md-4 align-items-center flex-wrap">
                    <a href={pageUrl('home')}>Explore trips</a>
                    <a href={pageUrl('surprise')}>Surprise Destination</a>
                    {user ? <>
                        <a href={pageUrl('trips')}>My bookings</a>
                        {user.role === 'admin' && <a href={pageUrl('admin')}>Admin</a>}
                        <div className="small lh-sm">
                            <div className="fw-semibold">{user.role === 'admin' ? 'Administrator' : 'Customer'}</div>
                            <div className="text-secondary text-break">{user.email}</div>
                        </div>
                        <ActionForm action="logout"><button className="btn btn-sm btn-outline-dark">Sign out</button></ActionForm>
                    </> : <a className="btn btn-sm btn-primary" href={pageUrl('login')}>Sign in</a>}
                </div>
            </nav>
        </header>
        <main>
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
