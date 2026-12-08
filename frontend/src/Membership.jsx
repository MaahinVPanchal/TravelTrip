import React from 'react';
import { checkoutUrl, pageUrl } from './api';

export function Membership({ data }) {
    const { user, plans, payments } = data;
    return <section className="container section-space member-page">
        <header className="member-heading">
            <h1>Membership plans</h1>
            {user?.role === 'customer' && <div className="member-account">
                <strong>{user.proExpiry ? 'Pro active' : 'Standard active'}</strong>
                {user.proExpiry && <span>Through {indianDate(user.proExpiry)} IST</span>}
            </div>}
        </header>
        <div className="row g-3">
            {plans.map(plan => <div className="col-md-6" key={plan.code}>
                <article className={`surface member-plan ${plan.code === 'pro' ? 'member-plan-pro' : ''}`}>
                    <h2>{plan.name}</h2>
                    {plan.code === 'pro' ? <>
                        {plan.amount && <p className="member-price"><strong>{plan.currency} {plan.amount}</strong><span> / {plan.duration_days} days</span></p>}
                        <ul className="member-benefits"><li>Everything in Standard</li><li>Surprise Destination</li><li>Travel-agent help with bookings, services, and destination planning</li></ul>
                        <div className="member-actions">
                            {!user ? <a className="btn member-cta" href={pageUrl('login')}>Sign in to try Pro</a> : user.role === 'customer' && <>
                                <a className="btn member-cta" href={checkoutUrl()}>{user.proExpiry ? 'Renew Pro' : 'Upgrade to Pro'}</a>
                                {user.proExpiry && <a href={pageUrl('assistance')}>Request agent help</a>}
                            </>}
                        </div>
                    </> : <>
                        <p className="member-price"><strong>Free</strong><span> / no expiry</span></p>
                        <ul className="member-benefits"><li>Browse tour packages</li><li>Book trips and manage your requests</li><li>Check weather and save packing lists</li></ul>
                    </>}
                </article>
            </div>)}
        </div>
        {payments.length > 0 && <section className="member-history">
            <h2>Recent test payments</h2>
            <div className="surface table-responsive"><table className="table align-middle mb-0">
                <thead><tr><th scope="col">Date (IST)</th><th scope="col">Amount</th><th scope="col">Status</th><th scope="col">Transaction ID or reference</th></tr></thead>
                <tbody>{payments.map(payment => <tr key={payment.reference}>
                    <td>{indianDate(payment.created_at)}</td><td>{payment.currency} {payment.amount}</td>
                    <td><span className={`member-status member-status-${payment.status}`}>{payment.status}</span></td>
                    <td className="font-monospace">{payment.transaction_id || payment.reference}</td>
                </tr>)}</tbody>
            </table></div>
        </section>}
    </section>;
}

function indianDate(value) {
    return new Intl.DateTimeFormat('en-IN', {
        dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Kolkata',
    }).format(new Date(value.replace(' ', 'T') + '+05:30'));
}

export function Assistance({ data, ActionForm }) {
    const { user, requests, agents, assistanceTopics, assistanceBookings, assistanceTopic, selectedBooking } = data;
    return <section className="container section-space member-page">
        <header className="member-heading"><h1>Travel-agent assistance</h1></header>
        {user.role === 'admin' && <details className="surface member-disclosure mb-4">
            <summary>Manage agent accounts <span>{agents.length}</span></summary>
            <ActionForm action="agent-create" className="member-disclosure-body">
            <h2 className="h4">Create agent account</h2>
            <div className="row g-3">
                <label className="col-md">Name<input className="form-control" name="name" maxLength="100" required /></label>
                <label className="col-md">Email<input className="form-control" name="email" type="email" maxLength="254" required /></label>
                <label className="col-md">Password<input className="form-control" name="password" type="password" minLength="10" maxLength="72" autoComplete="new-password" required /></label>
            </div>
            <button className="btn btn-primary mt-3">Create agent</button>
            {agents.length > 0 && <ul className="mt-3 mb-0">{agents.map(agent => <li key={agent.id}>{agent.name} · {agent.email}</li>)}</ul>}
            </ActionForm>
        </details>}
        {user.role === 'customer' && (user.proExpiry ? <details className="surface member-disclosure mb-4" open={!requests.length || Boolean(assistanceTopic)}>
            <summary>New request</summary>
            <ActionForm action="assistance-request" className="member-disclosure-body">
            <label className="d-block mb-3">Topic<select className="form-select" name="topic" defaultValue={assistanceTopics[assistanceTopic] ? assistanceTopic : 'booking'}>
                {Object.entries(assistanceTopics).map(([code, label]) => <option key={code} value={code}>{label}</option>)}
            </select></label>
            <label className="d-block mb-3">Booking (optional)<select className="form-select" name="booking" defaultValue={assistanceBookings.some(booking => Number(booking.id) === selectedBooking) ? selectedBooking : ''}>
                <option value="">Select a booking</option>
                {assistanceBookings.map(booking => <option key={booking.id} value={booking.id}>{booking.title} · {booking.departure}</option>)}
            </select></label>
            <label className="d-block mb-3">What do you need help with?<textarea className="form-control" name="details" maxLength="2000" required /></label>
            <button className="btn btn-primary">Send request</button>
            </ActionForm>
        </details> : <p><a href={pageUrl('membership')}>Get Pro to start a request</a></p>)}
        <h2 className="h4">{user.role === 'admin' ? 'Customer requests' : user.role === 'agent' ? 'Assigned requests' : 'Your requests'}</h2>
        {requests.length === 0 && <p className="surface member-empty">No requests yet.</p>}
        {requests.map(item => <article className="surface member-request mb-3" key={item.id}>
            <div className="member-request-heading"><h3>{assistanceTopics[item.topic]} <small>#{item.id}</small></h3><span className={`member-status member-status-${item.status}`}>{item.status}</span></div>
            <p className="text-secondary">{user.role !== 'customer' && `${item.customer_name} · `}{item.agent_name || 'Awaiting assignment'}</p>
            <p className="text-break">{item.details}</p>
            {item.booking_id && (user.role === 'agent' && item.status !== 'open' ? <p>Booking #{item.booking_id}</p> :
                <p><a href={pageUrl('booking', { id: item.booking_id })}>Open booking #{item.booking_id}</a></p>)}
            {item.response && <p className="member-reply text-break"><strong>Agent response</strong><br />{item.response}</p>}
            {item.status === 'open' && user.role === 'admin' && agents.length > 0 && <ActionForm action="assistance-assign">
                <input type="hidden" name="request" value={item.id} />
                <label className="d-block mb-2">Agent<select className="form-select" name="agent" defaultValue={item.agent_id || ''} required>
                    <option value="" disabled>Choose an agent</option>
                    {agents.map(agent => <option value={agent.id} key={agent.id}>{agent.name} · {agent.email}</option>)}
                </select></label>
                <button className="btn btn-outline-dark">Assign agent</button>
            </ActionForm>}
            {item.status === 'open' && user.role === 'agent' && <ActionForm action="assistance-resolve">
                <input type="hidden" name="request" value={item.id} />
                <label className="d-block mb-2">Response<textarea className="form-control" name="response" maxLength="2000" required /></label>
                <button className="btn btn-primary">Send response and resolve</button>
            </ActionForm>}
            {item.status === 'open' && user.role === 'agent' && item.topic === 'booking' && !item.booking_id && data.agentPackages.length > 0 &&
                <details className="mt-3">
                    <summary>Create a booking for this customer</summary>
                    <ActionForm action="assistance-book" className="mt-2">
                        <input type="hidden" name="request" value={item.id} />
                        <div className="row g-2">
                            <label className="col-md">Package<select className="form-select" name="package" required defaultValue="">
                                <option value="" disabled>Choose a package</option>
                                {data.agentPackages.map(trip => <option key={trip.id} value={trip.id}>{trip.title}</option>)}
                            </select></label>
                            <label className="col-md">Departure<input className="form-control" name="departure" type="date" min={data.minDeparture} max={data.maxDeparture} required /></label>
                            <label className="col-md">Travelers<input className="form-control" name="travelers" type="number" min="1" max="20" defaultValue="1" required /></label>
                        </div>
                        <button className="btn btn-outline-dark mt-2">Create booking request</button>
                    </ActionForm>
                </details>}
        </article>)}
    </section>;
}
