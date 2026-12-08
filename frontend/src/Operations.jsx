import React from 'react';
import { checkoutUrl, money, pageUrl } from './api';

export function BookingDetails({ data, ActionForm }) {
    const { booking, history, tourPayment } = data;
    const admin = data.user.role === 'admin';
    const agent = data.user.role === 'agent';
    return <section className="container section-space">
        <a href={pageUrl(admin ? 'admin' : agent ? 'assistance' : 'trips')}>Back to {admin ? 'admin dashboard' : agent ? 'assigned requests' : 'my bookings'}</a>
        <h1 className="mt-3">{booking.title}</h1>
        {Number(booking.total) === 0 && <p className="member-status member-status-succeeded">Complimentary Pro trip</p>}
        <p className="text-secondary">Booking #{booking.id} · <span className="text-capitalize">{booking.status}</span></p>
        {admin && <p>Customer: {booking.name} ({booking.email})</p>}
        <p>Departure {booking.departure} · Travelers {booking.travelers} · {money(booking.total)}</p>
        {data.user.proExpiry && <p><a href={pageUrl('assistance', { topic: 'booking', id: booking.id })}>Ask an agent about this booking</a></p>}
        {(tourPayment || booking.canPay) && <section className="surface p-3 mb-3">
            <h2 className="h5">Tour payment</h2>
            {tourPayment && <>
                <p className="mb-2">{{ succeeded: 'Paid', processing: 'Awaiting gateway confirmation', failed: 'Last attempt declined' }[tourPayment.status]} · {tourPayment.currency} {tourPayment.amount}</p>
                <p className="small text-break mb-2">Reference {tourPayment.transaction_id || tourPayment.reference}</p>
            </>}
            {booking.canPay && (data.user.role === 'customer' ? <a className="btn btn-primary" href={checkoutUrl(booking.id)}>Pay for trip</a> :
                <p className="mb-0">Awaiting customer payment.</p>)}
        </section>}
        {booking.canEdit && <ActionForm action="booking-update" className="surface p-4 mb-3">
            <h2 className="h4">Change booking request</h2>
            <div className="row g-3 mb-3">
                <div className="col-sm">
                    <label className="form-label" htmlFor="booking-departure">Departure</label>
                    <input className="form-control" id="booking-departure" name="departure" type="date"
                        min={data.minDeparture} max={data.maxDeparture} defaultValue={booking.departure} required />
                </div>
                <div className="col-sm">
                    <label className="form-label" htmlFor="booking-travelers">Travelers</label>
                    <input className="form-control" id="booking-travelers" name="travelers" type="number"
                        min="1" max="20" defaultValue={booking.travelers} required />
                </div>
            </div>
            <button className="btn btn-primary">Save changes</button>
        </ActionForm>}
        <div className="d-flex gap-2 flex-wrap">
            {booking.canDecide && <ActionForm action="status">
                <input type="hidden" name="booking" value={booking.id} />
                <button className="btn btn-primary me-2" name="status" value="confirmed">Confirm</button>
                <button className="btn btn-outline-danger" name="status" value="declined">Decline</button>
            </ActionForm>}
            {booking.canCancel && <details>
                <summary className="btn btn-outline-danger">Cancel booking</summary>
                <ActionForm action="booking-cancel" className="mt-2">
                    <button className="btn btn-danger">Confirm cancellation</button>
                </ActionForm>
            </details>}
        </div>
        <h2 className="h4 mt-4">Booking history</h2>
        <div className="surface table-responsive">
            <table className="table align-middle mb-0">
                <thead><tr><th scope="col">When</th><th scope="col">Action</th><th scope="col">Status</th>
                    <th scope="col">Departure</th><th scope="col">Travelers</th><th scope="col">Total</th></tr></thead>
                <tbody>{history.map(event => <tr key={event.id}>
                    <td>{event.created_at}</td>
                    <td className="text-capitalize">{event.action}{event.actor_role ? ' · ' + event.actor_role : ''}</td>
                    <td className="text-capitalize">{event.status}</td><td>{event.departure}</td>
                    <td>{event.travelers}</td><td>{money(event.total)}</td>
                </tr>)}</tbody>
            </table>
        </div>
    </section>;
}

export function Reports({ data }) {
    const { report, from, to } = data;
    return <section className="container section-space">
        <a href={pageUrl('admin')}>Back to admin dashboard</a>
        <h1 className="mt-3">Reports</h1>
        <form method="get" className="d-flex flex-wrap align-items-end gap-3 mb-4">
            <input type="hidden" name="page" value="reports" />
            <div><label className="form-label" htmlFor="report-from">Departure from</label>
                <input className="form-control" type="date" id="report-from" name="from" defaultValue={from} /></div>
            <div><label className="form-label" htmlFor="report-to">Departure through</label>
                <input className="form-control" type="date" id="report-to" name="to" defaultValue={to} /></div>
            <button className="btn btn-primary">Apply dates</button>
            <a className="btn btn-link" href={pageUrl('reports')}>Clear</a>
        </form>
        {report && <>
            <dl className="surface p-4 row g-3 mx-0">
                <div className="col-sm"><dt>Bookings</dt><dd>{report.summary.bookings}</dd></div>
                <div className="col-sm"><dt>Customers with bookings</dt><dd>{report.summary.customers}</dd></div>
                <div className="col-sm"><dt>Confirmed booking value</dt><dd>{money(report.summary.confirmed_value)}</dd></div>
                <div className="col-sm"><dt>Customer accounts (all dates)</dt>
                    <dd>{report.directory.customers} ({report.directory.retired} retired)</dd></div>
            </dl>
            <h2 className="h4">Booking status</h2>
            <dl className="surface p-4 row g-3 mx-0">
                {Object.entries(report.statuses).map(([status, count]) =>
                    <div className="col-sm" key={status}><dt className="text-capitalize">{status}</dt><dd>{count}</dd></div>)}
            </dl>
            <h2 className="h4 mt-4">Bookings by package</h2>
            {report.packages.length ? <div className="surface table-responsive">
                <table className="table align-middle mb-0">
                    <thead><tr><th scope="col">Package</th><th scope="col">Bookings</th><th scope="col">Customers</th>
                        <th scope="col">Confirmed value</th></tr></thead>
                    <tbody>{report.packages.map(row => <tr key={row.id}>
                        <td>{row.title}</td><td>{row.bookings}</td><td>{row.customers}</td>
                        <td>{money(row.confirmed_value)}</td>
                    </tr>)}</tbody>
                </table>
            </div> : <p>No bookings match this date range.</p>}
        </>}
    </section>;
}
