( function () {
	const pad = ( n ) => String( n ).padStart( 2, '0' );
	const ymd = ( d ) => `${ d.getFullYear() }-${ pad( d.getMonth() + 1 ) }-${ pad( d.getDate() ) }`;
	const parse = ( s ) => {
		const [ y, m, d ] = s.split( '-' ).map( Number );
		return new Date( y, m - 1, d );
	};
	const isoDay = ( d ) => ( d.getDay() === 0 ? 7 : d.getDay() ); // 1 = Monday ... 7 = Sunday.
	const esc = ( s ) => String( s ).replace( /[&<>"']/g, ( c ) => `&#${ c.charCodeAt( 0 ) };` );

	// iCalendar file so people can add the visit to any calendar app (floating local time).
	const ics = ( b, site ) => {
		const stamp = ( date, time ) => date.replace( /-/g, '' ) + 'T' + time.replace( ':', '' ) + '00';
		return [
			'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Bookwell//EN', 'BEGIN:VEVENT',
			`UID:bookwell-${ b.id }@${ location.hostname }`,
			`DTSTAMP:${ new Date().toISOString().replace( /[-:]/g, '' ).split( '.' )[ 0 ] }Z`,
			`DTSTART:${ stamp( b.date, b.time ) }`, `DTEND:${ stamp( b.date, b.end ) }`,
			`SUMMARY:${ b.service } at ${ site }`, `DESCRIPTION:Booking reference #${ b.id }`,
			'END:VEVENT', 'END:VCALENDAR',
		].join( '\r\n' );
	};

	document.querySelectorAll( 'form.bookwell' ).forEach( ( form ) => {
		// Config comes from data- attributes on each form (no globals, so it survives any script loading order).
		const cfg = form.dataset;
		const openDays = ( cfg.openDays || '1,2,3,4,5,6,7' ).split( ',' ).map( Number );
		const date = form.elements.date;
		const service = form.elements.service_id;
		const days = form.querySelector( '.bookwell-days' );
		const box = form.querySelector( '.bookwell-slots' );
		const msg = form.querySelector( '.bookwell-msg' );
		date.min = cfg.today;
		date.max = cfg.max;

		const say = ( text, ok ) => {
			msg.textContent = text;
			msg.className = 'bookwell-msg ' + ( ok ? 'is-ok' : 'is-error' );
		};

		// Next 14 open days as buttons; the native date input stays for later dates.
		const fmtDay = new Intl.DateTimeFormat( undefined, { weekday: 'short' } );
		const fmtMon = new Intl.DateTimeFormat( undefined, { month: 'short' } );
		const max = parse( cfg.max );
		for ( let d = parse( cfg.today ), n = 0; n < 14 && d <= max; d.setDate( d.getDate() + 1 ) ) {
			if ( ! openDays.includes( isoDay( d ) ) ) continue;
			n++;
			const l = document.createElement( 'label' );
			l.className = 'bookwell-day';
			l.innerHTML = `<input type="radio" name="day"><span class="bw-dow"></span><strong></strong><span class="bw-mon"></span>`;
			l.querySelector( 'input' ).value = ymd( d );
			l.querySelector( '.bw-dow' ).textContent = ymd( d ) === cfg.today ? 'Today' : fmtDay.format( d );
			l.querySelector( 'strong' ).textContent = d.getDate();
			l.querySelector( '.bw-mon' ).textContent = fmtMon.format( d );
			days.append( l );
		}
		days.addEventListener( 'change', ( e ) => {
			if ( e.target.name !== 'day' ) return;
			date.value = e.target.value;
			loadSlots();
		} );

		let latest = 0;
		const loadSlots = async () => {
			const run = ++latest; // Only the newest request may draw, so quick changes never duplicate the list.
			form.querySelectorAll( '.bookwell-day input' ).forEach( ( i ) => ( i.checked = i.value === date.value ) );
			box.querySelectorAll( 'label, p' ).forEach( ( n ) => n.remove() );
			if ( ! date.value ) return;
			box.classList.add( 'is-loading' );
			const r = await fetch( `${ cfg.api }/slots?service=${ service.value }&date=${ date.value }` );
			const data = await r.json();
			if ( run !== latest ) return;
			box.classList.remove( 'is-loading' );
			box.querySelectorAll( 'label, p' ).forEach( ( n ) => n.remove() );
			if ( ! r.ok || ! data.slots.length ) {
				const p = document.createElement( 'p' );
				p.textContent = r.ok ? 'No free times that day. Try another day.' : data.message;
				box.append( p );
				return;
			}
			data.slots.forEach( ( t ) => {
				const l = document.createElement( 'label' );
				l.className = 'bookwell-slot';
				l.innerHTML = `<input type="radio" name="time" required> <span></span>`;
				l.querySelector( 'input' ).value = t;
				l.querySelector( 'span' ).textContent = t;
				box.append( l );
			} );
		};

		date.addEventListener( 'change', loadSlots );
		service.addEventListener( 'change', loadSlots );

		const showConfirmation = ( b ) => {
			const panel = document.createElement( 'div' );
			panel.className = 'bookwell-done';
			panel.setAttribute( 'tabindex', '-1' );
			panel.innerHTML = `
				<div class="bookwell-done-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 5 5 9-10"/></svg></div>
				<h2>You're booked!</h2>
				<p>${ cfg.demo === '1' ? 'Demo booking confirmed on screen. No email was sent; your contact details were not saved.' : `We've sent a confirmation to <strong>${ esc( form.elements.email.value ) }</strong>.` }</p>
				<dl>
					<div><dt>Service</dt><dd>${ esc( b.service ) }</dd></div>
					<div><dt>When</dt><dd>${ esc( b.when ) }</dd></div>
					<div><dt>Length</dt><dd>${ esc( b.duration ) } min</dd></div>
					<div><dt>Reference</dt><dd>#${ esc( b.id ) }</dd></div>
				</dl>
				<div class="bookwell-done-actions">
					<a class="bookwell-ics" download="booking-${ esc( b.id ) }.ics">Add to calendar</a>
					<button type="button" class="bookwell-again">Book another</button>
				</div>`;
			const url = URL.createObjectURL( new Blob( [ ics( b, cfg.site ) ], { type: 'text/calendar' } ) );
			panel.querySelector( '.bookwell-ics' ).href = url;
			panel.querySelector( '.bookwell-again' ).addEventListener( 'click', () => {
				URL.revokeObjectURL( url );
				panel.remove();
				form.reset();
				date.value = '';
				loadSlots();
				form.hidden = false;
				form.scrollIntoView( { behavior: 'smooth', block: 'start' } );
			} );
			form.hidden = true;
			form.after( panel );
			panel.focus();
			panel.scrollIntoView( { behavior: 'smooth', block: 'start' } );
		};

		form.addEventListener( 'submit', async ( e ) => {
			e.preventDefault();
			const body = Object.fromEntries( new FormData( form ) );
			delete body.day;
			if ( ! body.time ) return say( 'Please pick a time.', false );
			if ( ! body.name || ! /\S+@\S+\.\S+/.test( body.email ) ) return say( 'Please add your name and a valid email.', false );
			const btn = form.querySelector( 'button[type=submit]' );
			btn.disabled = true;
			say( '', true );
			try {
				const r = await fetch( `${ cfg.api }/bookings`, {
					method: 'POST',
					headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
					body: JSON.stringify( body ),
				} );
				const data = await r.json();
				if ( ! r.ok ) {
					say( data.message || 'Something went wrong.', false );
					if ( r.status === 409 ) loadSlots();
					return;
				}
				showConfirmation( data );
				if ( typeof window.track === 'function' ) window.track( 'demo_booking_completed', { demo: true, service_id: Number( body.service_id ), source: 'bookwell' } );
				if ( body.contact_ahmed === '1' ) {
					const note = document.createElement( 'p' );
					note.className = 'bookwell-enquiry-status'; note.setAttribute( 'role', 'status' );
					form.nextElementSibling.append( note );
					note.textContent = 'Saving your separate project enquiry…';
					try {
						if ( ! window.AladdinContact ) throw new Error( 'Contact service unavailable' );
						await window.AladdinContact.send( { name: body.name, email: body.email, message: 'I tried the Bookwell demo and opted in to discuss a project with Ahmed.', site: 'bookwell_booking_optin' } );
						note.textContent = 'Your project enquiry is saved for Ahmed. Your demo booking stays separate.';
					} catch ( error ) { note.textContent = 'Your demo booking succeeded. We could not confirm your project enquiry; please use Contact Ahmed if you need to follow up.'; }
				}
			} finally {
				btn.disabled = false;
			}
		} );

		// Came from a "Book this" link: open the first day that still has free times.
		if ( new URLSearchParams( location.search ).has( 'service' ) ) {
			( async () => {
				for ( const input of days.querySelectorAll( 'input' ) ) {
					const r = await fetch( `${ cfg.api }/slots?service=${ service.value }&date=${ input.value }` );
					const data = r.ok ? await r.json() : { slots: [] };
					if ( data.slots.length ) {
						if ( ! date.value ) {
							date.value = input.value;
							loadSlots();
						}
						return;
					}
				}
			} )();
		}
	} );
} )();
