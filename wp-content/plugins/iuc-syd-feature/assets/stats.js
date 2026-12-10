( function () {
	'use strict';

	var d = window.iucStats;

	if ( ! d || ! window.Chart ) {
		return;
	}

	var TEAL = [ '#0a423c', '#0b6e63', '#1d9e75', '#5dcaa5', '#9fe1cb', '#c9e9df' ];
	var STATUS = { 'Godkända': '#0b6e63', 'Väntar': '#c98a1b', 'Avvisade': '#9b2c22' };
	var GRID = '#e7e7e7';
	var INK = '#56615b';

	function el( id ) {
		return document.getElementById( id );
	}

	function sum( a ) {
		return a.reduce( function ( x, y ) { return x + y; }, 0 );
	}

	function days( n ) {
		return n + ( 1 === n ? ' dag' : ' dagar' );
	}

	function waitColor( n ) {
		return n >= 5 ? '#9b2c22' : n >= 3 ? '#c98a1b' : '#0b6e63';
	}

	var base = { responsive: true, maintainAspectRatio: false };

	/* Pie */
	var pieKey = 'bransch';

	function pieColors( key, labels ) {
		if ( 'status' === key ) {
			return labels.map( function ( l ) { return STATUS[ l ]; } );
		}

		return labels.map( function ( l, i ) { return TEAL[ Math.min( i, TEAL.length - 1 ) ]; } );
	}

	function go( q ) {
		var u = new URL( d.links.list, window.location.href );
		Object.keys( q ).forEach( function ( k ) { u.searchParams.set( k, q[ k ] ); } );
		window.location.href = u.toString();
	}

	var pie = new Chart( el( 'iuc-stats-pie' ), {
		type: 'doughnut',
		data: { labels: [], datasets: [ { data: [], backgroundColor: [], borderColor: '#ffffff', borderWidth: 2 } ] },
		options: Object.assign( {}, base, {
			cutout: '58%',
			onClick: function ( e, items ) {
				if ( ! items.length ) { return; }
				var label = pie.data.labels[ items[ 0 ].index ];
				var q = {};
				if ( pieKey === 'status' ) {
					q.status = label === 'Godkända' ? 'publish' : 'pending';
				} else {
					if ( label === 'Övriga' || label === 'Okänd' ) { return; }
					q[ pieKey ] = label;
				}
				go( q );
			},
			onHover: function ( e, items ) {
				var ok = items.length && [ 'Övriga', 'Okänd' ].indexOf( pie.data.labels[ items[ 0 ].index ] ) < 0;
				e.native.target.style.cursor = ok ? 'pointer' : 'default';
			},
			plugins: {
				legend: { display: false },
				tooltip: { callbacks: { label: function ( c ) {
					return ' ' + c.label + ': ' + c.raw + ' (' + Math.round( c.raw / sum( c.dataset.data ) * 100 ) + ' %)';
				} } }
			}
		} )
	} );

	function drawPie() {
		var g = d.groups[ pieKey ];
		var colors = pieColors( pieKey, g.l );
		var total = sum( g.v );

		pie.data.labels = g.l;
		pie.data.datasets[ 0 ].data = g.v;
		pie.data.datasets[ 0 ].backgroundColor = colors;
		pie.update();

		el( 'iuc-stats-pie' ).setAttribute( 'aria-label', 'Cirkeldiagram över antal företag per ' + pieKey );
		el( 'iuc-stats-pie-legend' ).innerHTML = '';

		g.l.forEach( function ( label, i ) {
			var li = document.createElement( 'li' );
			var sw = document.createElement( 'i' );
			var b = document.createElement( 'b' );

			sw.style.background = colors[ i ];
			b.textContent = g.v[ i ] + ' · ' + Math.round( g.v[ i ] / total * 100 ) + ' %';
			li.appendChild( sw );
			li.appendChild( document.createTextNode( label ) );
			li.appendChild( b );
			el( 'iuc-stats-pie-legend' ).appendChild( li );
		} );
	}

	/* Waiting time */
	if ( d.waiting.length ) {
		new Chart( el( 'iuc-stats-wait' ), {
			type: 'bar',
			data: {
				labels: d.waiting.map( function ( w ) { return w.name; } ),
				datasets: [ {
					data: d.waiting.map( function ( w ) { return w.days; } ),
					backgroundColor: d.waiting.map( function ( w ) { return waitColor( w.days ); } ),
					borderRadius: 4,
					barThickness: 22
				} ]
			},
			options: Object.assign( {}, base, {
				indexAxis: 'y',
				onClick: function ( e, items ) {
					if ( items.length && d.waiting[ items[ 0 ].index ].url ) {
						window.location.href = d.waiting[ items[ 0 ].index ].url;
					}
				},
				onHover: function ( e, items ) { e.native.target.style.cursor = items.length ? 'pointer' : 'default'; },
				plugins: { legend: { display: false }, tooltip: { callbacks: { label: function ( c ) { return ' ' + days( c.raw ); } } } },
				scales: {
					x: { beginAtZero: true, grace: '18%', grid: { color: GRID }, ticks: { stepSize: 1, precision: 0 } },
					y: { grid: { display: false } }
				}
			} ),
			plugins: [ {
				id: 'valueLabels',
				afterDatasetsDraw: function ( chart ) {
					var ctx = chart.ctx;

					ctx.save();
					ctx.font = '600 12px sans-serif';
					ctx.fillStyle = INK;
					ctx.textBaseline = 'middle';
					chart.getDatasetMeta( 0 ).data.forEach( function ( bar, i ) {
						ctx.fillText( chart.data.datasets[ 0 ].data[ i ] + ' d', bar.x + 6, bar.y );
					} );
					ctx.restore();
				}
			} ]
		} );
	} else {
		el( 'iuc-stats-wait-wrap' ).hidden = true;
		el( 'iuc-stats-wait-empty' ).hidden = false;
	}

	/* New users */
	var weeks = 8;
	var line = new Chart( el( 'iuc-stats-users' ), {
		type: 'line',
		data: { labels: [], datasets: [ {
			data: [],
			borderColor: '#0b6e63',
			backgroundColor: 'rgba(11,110,99,.10)',
			fill: true,
			cubicInterpolationMode: 'monotone',
			pointRadius: 4,
			pointBackgroundColor: '#0b6e63',
			pointBorderColor: '#ffffff',
			pointBorderWidth: 2
		} ] },
		options: Object.assign( {}, base, {
			plugins: { legend: { display: false }, tooltip: { callbacks: { label: function ( c ) { return ' ' + c.raw + ' nya användare'; } } } },
			scales: {
				y: { beginAtZero: true, grid: { color: GRID }, ticks: { precision: 0 } },
				x: { grid: { display: false } }
			}
		} )
	} );

	function drawLine() {
		line.data.labels = d.weeks.l.slice( -weeks );
		line.data.datasets[ 0 ].data = d.weeks.v.slice( -weeks );
		line.update();
	}

	/* Events */
	if ( d.events.v.length && sum( d.events.v ) > 0 ) {
		new Chart( el( 'iuc-stats-events' ), {
			type: 'bar',
			data: { labels: d.events.l, datasets: [ { data: d.events.v, backgroundColor: '#0b6e63', borderRadius: 4, maxBarThickness: 36 } ] },
			options: Object.assign( {}, base, {
				plugins: { legend: { display: false }, tooltip: { callbacks: { label: function ( c ) { return ' ' + c.raw + ' anmälda'; } } } },
				scales: {
					y: { beginAtZero: true, grid: { color: GRID }, ticks: { precision: 0 } },
					x: { grid: { display: false }, ticks: { autoSkip: false, maxRotation: 35, font: { size: 11 } } }
				}
			} )
		} );
	} else {
		el( 'iuc-stats-events-wrap' ).hidden = true;
		el( 'iuc-stats-events-empty' ).hidden = false;
	}

	/* Toggles */
	function bindToggle( id, attr, onChange ) {
		var buttons = el( id ).querySelectorAll( 'button' );

		buttons.forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				buttons.forEach( function ( other ) {
					var on = other === btn;

					other.classList.toggle( 'is-on', on );
					other.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
				} );
				onChange( btn.getAttribute( attr ) );
			} );
		} );
	}

	bindToggle( 'iuc-stats-pie-toggle', 'data-key', function ( key ) {
		pieKey = key;
		drawPie();
	} );

	bindToggle( 'iuc-stats-weeks-toggle', 'data-weeks', function ( n ) {
		weeks = parseInt( n, 10 );
		drawLine();
	} );

	drawPie();
	drawLine();

	/* Ladda om när man kommer tillbaka till fliken, så godkännanden syns direkt. */
	var hiddenAt = 0;
	document.addEventListener( 'visibilitychange', function () {
		if ( document.hidden ) {
			hiddenAt = Date.now();
		} else if ( hiddenAt && Date.now() - hiddenAt > 3000 ) {
			window.location.reload();
		}
	} );
	window.addEventListener( 'pageshow', function ( e ) {
		if ( e.persisted ) { window.location.reload(); }
	} );
}() );
