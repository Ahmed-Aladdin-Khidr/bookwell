( function () {
	// Config comes from data- attributes on each form (no globals, so it survives any script loading order).
	document.querySelectorAll( 'form.bookwell' ).forEach( ( form ) => {
		const cfg = form.dataset;
		const date = form.elements.date;
		const service = form.elements.service_id;
		const box = form.querySelector( '.bookwell-slots' );
		const msg = form.querySelector( '.bookwell-msg' );
		date.min = cfg.today;
		date.max = cfg.max;

		const say = ( text, ok ) => {
			msg.textContent = text;
			msg.className = 'bookwell-msg ' + ( ok ? 'is-ok' : 'is-error' );
		};

		let latest = 0;
		const loadSlots = async () => {
			const run = ++latest; // Only the newest request may draw, so quick changes never duplicate the list.
			box.querySelectorAll( 'label, p' ).forEach( ( n ) => n.remove() );
			if ( ! date.value ) return;
			const r = await fetch( `${ cfg.api }/slots?service=${ service.value }&date=${ date.value }` );
			const data = await r.json();
			if ( run !== latest ) return;
			box.querySelectorAll( 'label, p' ).forEach( ( n ) => n.remove() );
			if ( ! r.ok || ! data.slots.length ) {
				const p = document.createElement( 'p' );
				p.textContent = r.ok ? 'No free times that day. Try another date.' : data.message;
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

		form.addEventListener( 'submit', async ( e ) => {
			e.preventDefault();
			const body = Object.fromEntries( new FormData( form ) );
			if ( ! body.time ) return say( 'Please pick a time.', false );
			const btn = form.querySelector( 'button' );
			btn.disabled = true;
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
				say( `Booked! Reference #${ data.id }. A confirmation email is on its way.`, true );
				form.reset();
				box.querySelectorAll( 'label' ).forEach( ( n ) => n.remove() );
			} finally {
				btn.disabled = false;
			}
		} );
	} );
} )();
