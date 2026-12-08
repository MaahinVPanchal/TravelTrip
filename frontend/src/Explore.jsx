import React from 'react';
import { money, pageUrl } from './api';
import Weather from './Weather';

export function TypeOptions({ types, any = false }) {
    return <>
        {any && <option value="">Any trip type</option>}
        {types.map(type => <option key={type}>{type}</option>)}
    </>;
}

function TripCard({ trip }) {
    return <article className="trip-card h-100">
        <div className="trip-photo">
            {trip.image_url && <img src={trip.image_url} alt="" loading="lazy" width="600" height="400" />}
            <span className="trip-type">{trip.trip_type}</span>
        </div>
        <div className="p-4">
            <p className="meta mb-2">{trip.destination}, {trip.region} · {trip.days} days</p>
            <h3 className="h4">{trip.title}</h3>
            <p className="text-secondary">{trip.description}</p>
            <div className="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                <div><strong>{money(trip.price)}</strong> <small className="text-secondary">/ person</small></div>
                <a className="btn btn-outline-dark" href={pageUrl('package', { id: trip.id })}>View trip <span aria-hidden="true">↗</span></a>
            </div>
        </div>
    </article>;
}

function SurpriseWheel({ data, ActionForm }) {
    return <>
        <div className="surprise-stage">
            <div className={'surprise-wheel-box' + (data.selectedReward ? ' surprise-revealed' : '')} aria-hidden="true">
                <div className="surprise-pointer" /><div className="surprise-wheel"><span>✦</span></div>
            </div>
            <div className="surprise-stage-content">
                <h2>Spin for your next trip</h2>
                <p>Each qualifying confirmed booking made during Pro unlocks one complimentary trip for one traveler.</p>
                {!data.rewards.length && <a className="btn btn-sun" href={pageUrl('home') + '#packages'}>Browse tours</a>}
            </div>
        </div>
        {data.rewards.map(reward => <article className="surface surprise-reward" key={reward.id}>
            {reward.prize_image && <img src={reward.prize_image} width="320" height="220" alt="" loading="lazy" />}
            <div>
                <p className="meta mb-1">Reward from {reward.title} · Booking #{reward.id}</p>
                <h3>{reward.prize_title || 'Your wheel spin is ready'}</h3>
                {reward.prize_title && <p>{reward.prize_destination} · {reward.prize_days} days · ₹0 for one traveler</p>}
                {reward.reward_booking_id ? <a href={pageUrl('booking', { id: reward.reward_booking_id })}>View complimentary booking</a> :
                    <ActionForm action={reward.prize_title ? 'surprise-reserve' : 'surprise-spin'}>
                        <input type="hidden" name="source" value={reward.id} />
                        {reward.prize_title && <label className="form-label me-2">Departure
                            <input className="form-control mt-1" type="date" name="departure" min={data.minDeparture} max={data.maxDeparture} required />
                        </label>}
                        <button className="btn btn-primary">{reward.prize_title ? 'Request free trip' : 'Spin the wheel'}</button>
                    </ActionForm>}
            </div>
        </article>)}
    </>;
}

export function Explore({ data, params, ActionForm }) {
    const surprise = data.page === 'surprise';
    return <>
        {!surprise && <section className="container pt-4 pt-lg-5">
            <div className="travel-hero">
                <div className="hero-copy">
                    <h1>Find your next<br /><em>getaway.</em></h1>
                    <p>Explore coastal weekends, mountain trails, and heritage trips across India.</p>
                    <div className="d-flex flex-wrap gap-2">
                        <a className="btn btn-sun" href="#packages">Browse trips <span aria-hidden="true">↓</span></a>
                        <a className="btn btn-hero-ghost" href={pageUrl('surprise')}>Surprise me <span aria-hidden="true">↗</span></a>
                    </div>
                </div>
                <img className="hero-image" alt="" fetchPriority="high"
                    src="https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=1600&q=85" />
            </div>
        </section>}
        <section className={'container section-space' + (surprise ? ' narrow' : '')} id="packages">
            {surprise ? <>
                <h1>Surprise Destination</h1>
                <SurpriseWheel data={data} ActionForm={ActionForm} />
                <h2 className="h3 mt-5">Explore a surprise getaway</h2>
                <p className="text-secondary">Choose a trip style or budget to find a package at its listed price.</p>
            </> : <h2>Explore trips</h2>}
            <form method="get" action="#packages" className="surface filter-panel row g-3 align-items-end mx-0 mb-4 p-3">
                <input type="hidden" name="page" value={data.page} />
                <div className="col-sm">
                    <label htmlFor="type" className="form-label">Trip type</label>
                    <select id="type" name="type" className="form-select" defaultValue={params.get('type') || ''}>
                        <TypeOptions types={data.tripTypes} any />
                    </select>
                </div>
                <div className="col-sm">
                    <label htmlFor="budget" className="form-label">Max budget per person (₹)</label>
                    <input id="budget" name="budget" className="form-control" type="number" min="1" max="10000000"
                        defaultValue={params.get('budget') || ''} placeholder="Any budget" />
                </div>
                <div className="col-sm-auto">
                    {surprise ? <button className="btn btn-primary" name="reveal" value="1">Reveal a trip</button> : <>
                        <button className="btn btn-primary">Filter trips</button>
                        <a href={pageUrl('home') + '#packages'} className="btn btn-link">Clear</a>
                    </>}
                </div>
            </form>
            {data.packages.length > 0 ? <div className="row g-4">
                {data.packages.map(trip => <div className={surprise ? 'col-12' : 'col-md-6 col-lg-4'} key={trip.id}><TripCard trip={trip} /></div>)}
            </div> : !data.error && (!surprise || params.has('reveal')) &&
                <p className="surface p-4">No trips match these filters. Try a different style or a higher budget.</p>}
        </section>
    </>;
}

export function Trip({ data, ActionForm }) {
    const trip = data.package;
    return <section className="container section-space">
        <div className="row g-4">
            <div className="col-lg-8">
                {trip.image_url && <img className="detail-image mb-4" src={trip.image_url} alt="" />}
                <p className="meta mb-2">{trip.destination}, {trip.region} · {trip.days} days · {trip.trip_type}</p>
                <h1>{trip.title}</h1>
                <p className="lead" style={{ whiteSpace: 'pre-line' }}>{trip.description}</p>
                {data.services.length > 0 && <>
                    <h2 className="h4 mt-4">What’s included</h2>
                    <ul>{data.services.map(service => <li key={service}>{service}</li>)}</ul>
                </>}
                {data.user?.proExpiry && <p><a href={pageUrl('assistance', { topic: 'services' })}>Ask an agent about trip services</a></p>}
                <Weather trip={trip} />
            </div>
            <div className="col-lg-4">
                    <aside className="surface booking-panel p-4">
                    <h2 className="h4">Request this trip</h2>
                    <p><strong className="fs-3">{money(trip.price)}</strong> per person</p>
                    {data.user?.role === 'agent' ? <a href={pageUrl('assistance')}>Open assigned requests</a> : data.user ? <>
                        <ActionForm action="book">
                            <input type="hidden" name="request_token" value={data.requestToken} />
                            <label htmlFor="departure" className="form-label">Departure date</label>
                            <input id="departure" name="departure" type="date" className="form-control mb-3" required
                                min={data.minDeparture} max={data.maxDeparture} />
                            <label htmlFor="travelers" className="form-label">Travelers</label>
                            <input id="travelers" name="travelers" type="number" className="form-control mb-3"
                                min="1" max="20" defaultValue="1" required />
                            <button className="btn btn-primary w-100">Submit booking request</button>
                        </ActionForm>
                        <p className="small text-secondary mt-3 mb-0">Track your request under My bookings.</p>
                    </> : <a className="btn btn-primary w-100" href={pageUrl('login', { id: trip.id })}>Sign in to book</a>}
                </aside>
                <a className="btn btn-outline-dark w-100 mt-3" href={pageUrl('packing', { id: trip.id })}>Build a packing checklist</a>
            </div>
        </div>
    </section>;
}

export function Packing({ data, params, ActionForm }) {
    const trip = data.package;
    return <section className="container section-space narrow">
        <a href={pageUrl('package', { id: trip.id })}>← Back to trip</a>
        <h1 className="mt-3">Packing checklist</h1>
        <p>{trip.title} · {trip.days} days · {trip.trip_type}</p>
        <form method="get" className="surface p-4 mb-3">
            <input type="hidden" name="page" value="packing" />
            <input type="hidden" name="id" value={trip.id} />
            <label htmlFor="conditions" className="form-label">Expected weather</label>
            <div className="d-flex gap-2 flex-wrap">
                <select name="conditions" id="conditions" className="form-select w-auto" defaultValue={params.get('conditions') || ''}>
                    <option value="">Mild or unsure</option>
                    <option value="cold">Cold</option>
                    <option value="rain">Rainy</option>
                    <option value="hot">Hot</option>
                </select>
                <button className="btn btn-outline-dark">Update suggestions</button>
            </div>
        </form>
        <ActionForm action="packing" className="surface p-4">
            {Object.entries(data.items).map(([key, label]) => <div className="form-check mb-2" key={key}>
                <input className="form-check-input" id={'item-' + key} name="checked[]" type="checkbox"
                    value={key} defaultChecked={data.checked.includes(key)} />
                <label className="form-check-label" htmlFor={'item-' + key}>{label}</label>
            </div>)}
            {data.user ? <button className="btn btn-primary mt-3">Save checklist</button>
                : <a className="btn btn-primary mt-3" href={pageUrl('login', { id: trip.id, return: 'packing' })}>Sign in to save a checklist</a>}
        </ActionForm>
    </section>;
}
