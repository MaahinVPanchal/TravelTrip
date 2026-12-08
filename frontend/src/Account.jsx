import React from 'react';
import { checkoutUrl, money, pageUrl } from './api';
import { TypeOptions } from './Explore';

export function SignIn({ data, params, ActionForm }) {
    const register = data.page === 'register';
    const title = register ? 'Create an account' : 'Sign in';
    const other = Object.fromEntries(params);
    delete other.page;

    return <section className="container section-space narrow">
        <div className="surface p-4 p-sm-5">
            <h1 className="mb-4">{title}</h1>
            <ActionForm action={data.page}>
                {register && <>
                    <label htmlFor="name" className="form-label">Name</label>
                    <input className="form-control mb-3" id="name" name="name" autoComplete="name" maxLength="100" required />
                </>}
                <label htmlFor="email" className="form-label">Email</label>
                <input className="form-control mb-3" id="email" name="email" type="email" autoComplete="email" maxLength="254" required />
                <label htmlFor="password" className="form-label">Password</label>
                <input className="form-control mb-3" id="password" name="password" type="password"
                    autoComplete={register ? 'new-password' : 'current-password'} minLength={register ? 10 : undefined} maxLength="72" required />
                <button className="btn btn-primary">{title}</button>
                <a className="btn btn-link" href={pageUrl(register ? 'login' : 'register', other)}>
                    {register ? 'Sign in' : 'Create an account'}
                </a>
            </ActionForm>
        </div>
    </section>;
}

export function Bookings({ data, ActionForm }) {
    const admin = data.page === 'admin';
    return <section className="container section-space">
        <h1>{admin ? 'Admin dashboard' : 'My bookings'}</h1>
        {admin && <>
            <div className="d-flex gap-2 mt-3">
                <a className="btn btn-outline-dark" href={pageUrl('customers')}>Customers</a>
                <a className="btn btn-outline-dark" href={pageUrl('reports')}>Reports</a>
            </div>
            <h2 className="h4 mt-4">Booking requests</h2>
        </>}
        <form method="get" className="d-flex gap-2 flex-wrap align-items-center mt-3">
            <input type="hidden" name="page" value={data.page} />
            <label htmlFor="booking-status">Status</label>
            <select className="form-select w-auto text-capitalize" id="booking-status" name="status" defaultValue={data.bookingStatus}>
                <option value="">All statuses</option>
                {data.bookingStatuses.map(status => <option key={status} value={status}>{status}</option>)}
            </select>
            <button className="btn btn-outline-dark">Filter</button>
        </form>
        {data.bookings.length ? <div className="surface table-responsive mt-3">
            <table className="table align-middle mb-0">
                <thead><tr>
                    <th scope="col">Trip</th>
                    {admin && <th scope="col">Customer</th>}
                    <th scope="col">Departure</th><th scope="col">Travelers</th><th scope="col">Total</th><th scope="col">Status</th>
                    {admin && <th scope="col">Decision</th>}
                </tr></thead>
                <tbody>{data.bookings.map(booking => <tr key={booking.id}>
                    <td><a href={pageUrl('booking', { id: booking.id })}>{booking.title}</a>{' '}
                        <small className="text-secondary">#{booking.id}</small></td>
                    {admin && <td>{booking.name}<br /><small>{booking.email}</small></td>}
                    <td>{booking.departure}</td><td>{booking.travelers}</td><td>{money(booking.total)}</td>
                    <td>
                        <span className={'text-capitalize booking-status status-' + booking.status}>{booking.status}</span>
                        {booking.canPay && (admin ? <small className="d-block mt-1">Awaiting payment</small> :
                            <a className="d-block mt-1" href={checkoutUrl(booking.id)}>Pay for trip</a>)}
                        {booking.payment_status === 'succeeded' && <small className="d-block mt-1">Paid</small>}
                    </td>
                    {admin && <td>
                        {booking.canDecide ? <ActionForm action="status" className="d-flex gap-2">
                            <input type="hidden" name="booking" value={booking.id} />
                            <button className="btn btn-sm btn-primary" name="status" value="confirmed">Confirm</button>
                            <button className="btn btn-sm btn-outline-danger" name="status" value="declined">Decline</button>
                        </ActionForm> : booking.status === 'pending' ? 'Departure passed' : null}
                    </td>}
                </tr>)}</tbody>
            </table>
        </div> : <p className="surface p-4 mt-3">
            {data.bookingStatus ? 'No bookings match this status.' : 'There are no booking requests yet.'}
        </p>}
        {admin && <>
            <div className="d-flex justify-content-between align-items-center gap-3 mt-5 mb-3">
                <h2 className="h4 m-0">Tour packages</h2>
                <a className="btn btn-primary" href={pageUrl('edit')}>Add package</a>
            </div>
            <ul className="list-group">
                {data.packages.map(trip => <li className="list-group-item d-flex align-items-center justify-content-between gap-3" key={trip.id}>
                    <div><strong>{trip.title}</strong><br /><small>{trip.destination} · {Number(trip.active) ? 'Published' : 'Hidden'}</small></div>
                    <a className="btn btn-sm btn-outline-dark" href={pageUrl('edit', { id: trip.id })}>Edit</a>
                </li>)}
            </ul>
        </>}
    </section>;
}

export function Customers({ data }) {
    return <section className="container section-space">
        <a href={pageUrl('admin')}>Back to admin dashboard</a>
        <div className="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
            <h1>Customers</h1><a className="btn btn-primary" href={pageUrl('customer')}>Add customer</a>
        </div>
        <form method="get" action={pageUrl('customers')} className="mb-4">
            <input type="hidden" name="page" value="customers" />
            <label htmlFor="customer-search" className="form-label">Search by name or email</label>
            <div className="d-flex flex-wrap gap-2">
                <input className="form-control w-auto" id="customer-search" name="q" type="search"
                    defaultValue={data.search} maxLength={254} />
                <button className="btn btn-primary">Search</button>
                {data.search && <a className="btn btn-link" href={pageUrl('customers')}>Clear</a>}
            </div>
        </form>
        {data.customers.length ? <div className="surface table-responsive">
            <table className="table align-middle mb-0">
                <thead><tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
                <tbody>{data.customers.map(customer => <tr key={customer.id}>
                    <td>{customer.name}</td><td>{customer.email}</td>
                    <td>{Number(customer.active) ? 'Active' : 'Retired'}</td>
                    <td><a href={pageUrl('customer', { id: customer.id })}>Edit</a></td>
                </tr>)}</tbody>
            </table>
        </div> : <p>No customers found.</p>}
        {(data.after > 0 || data.nextCustomer !== null) && <nav className="d-flex gap-3 mt-3" aria-label="Customer pages">
            {data.after > 0 && <a href={pageUrl('customers', { q: data.search })}>First page</a>}
            {data.nextCustomer !== null &&
                <a href={pageUrl('customers', { q: data.search, after: data.nextCustomer })}>Next page</a>}
        </nav>}
    </section>;
}

export function EditCustomer({ data, ActionForm }) {
    const { customer } = data;
    const existing = Boolean(Number(customer.id));
    const active = Boolean(Number(customer.active));
    return <section className="container section-space narrow">
        <a href={pageUrl('customers')}>Back to customers</a>
        <h1 className="mt-3">{existing ? 'Edit customer' : 'Add customer'}</h1>
        <ActionForm action="customer-save" className="surface p-4">
            <label htmlFor="customer-name" className="form-label">Name</label>
            <input className="form-control mb-3" id="customer-name" name="name" defaultValue={customer.name}
                autoComplete="name" required maxLength={100} />
            <label htmlFor="customer-email" className="form-label">Sign-in email</label>
            <input className="form-control mb-3" id="customer-email" name="email" type="email"
                defaultValue={customer.email} required maxLength={254} />
            {existing && <div className="form-check mb-3">
                <input className="form-check-input" type="checkbox" id="customer-email-confirmed" name="email_confirmed" value="1" />
                <label className="form-check-label" htmlFor="customer-email-confirmed">I confirmed the new email with the customer</label>
            </div>}
            <label htmlFor="customer-phone" className="form-label">Phone</label>
            <input className="form-control mb-3" id="customer-phone" name="phone" type="tel"
                defaultValue={customer.phone} maxLength={40} />
            <label htmlFor="customer-address" className="form-label">Address</label>
            <textarea className="form-control mb-3" id="customer-address" name="address"
                defaultValue={customer.address} maxLength={500} rows="2" />
            {!existing && <>
                <label htmlFor="customer-password" className="form-label">Initial password</label>
                <input className="form-control mb-3" id="customer-password" name="password" type="password"
                    autoComplete="new-password" minLength={10} maxLength={72} required />
            </>}
            <button className="btn btn-primary">{existing ? 'Save changes' : 'Create customer'}</button>
        </ActionForm>
        {existing && <div className="surface p-4 mt-3">
            {active ? <details>
                <summary>Retire account</summary>
                <p className="mt-2">The customer loses sign-in access. Their booking records stay in the system.</p>
                <ActionForm action="customer-retire">
                    <button className="btn btn-outline-danger">Confirm retirement</button>
                </ActionForm>
            </details> : <ActionForm action="customer-restore">
                <p>This account is retired.</p>
                <button className="btn btn-outline-dark">Restore sign-in access</button>
            </ActionForm>}
        </div>}
    </section>;
}

export function EditTrip({ data, ActionForm }) {
    const trip = data.package;
    return <section className="container section-space narrow">
        <a href={pageUrl('admin')}>← Admin dashboard</a>
        <h1 className="mt-3">{trip.id ? 'Edit package' : 'Add package'}</h1>
        <ActionForm action="package" className="surface p-4">
            <label htmlFor="title" className="form-label">Package title</label>
            <input className="form-control mb-3" id="title" name="title" defaultValue={trip.title} maxLength="120" required />
            <label htmlFor="destination" className="form-label">Destination</label>
            <select className="form-select mb-3" id="destination" name="destination" required defaultValue={trip.destination_id ?? ''}>
                <option value="">Choose a destination</option>
                {data.destinations.map(destination => <option key={destination.id} value={destination.id}>{destination.name}</option>)}
            </select>
            <label htmlFor="type" className="form-label">Trip type</label>
            <select id="type" name="type" className="form-select mb-3" defaultValue={trip.trip_type}>
                <TypeOptions types={data.tripTypes} />
            </select>
            <label htmlFor="description" className="form-label">Description</label>
            <textarea className="form-control mb-3" id="description" name="description" rows="4" maxLength="5000"
                defaultValue={trip.description} required />
            <label htmlFor="price" className="form-label">Price per person (₹)</label>
            <input type="number" className="form-control mb-3" id="price" name="price" min="1" max="10000000" defaultValue={trip.price} required />
            <label htmlFor="days" className="form-label">Duration (days)</label>
            <input type="number" className="form-control mb-3" id="days" name="days" min="1" max="90" defaultValue={trip.days} required />
            <div className="form-check mb-3">
                <input type="checkbox" className="form-check-input" id="active" name="active" defaultChecked={Boolean(Number(trip.active ?? 1))} />
                <label htmlFor="active" className="form-check-label">Publish package</label>
            </div>
            <button className="btn btn-primary">Save package</button>
        </ActionForm>
    </section>;
}
