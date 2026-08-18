( function () {
	'use strict';

	const settings = window.wc.wcSettings.getPaymentMethodData( 'rahbar_ipg', {} );
	const title = window.wp.htmlEntities.decodeEntities( settings.title || 'Rahbar IPG' );
	const description = window.wp.htmlEntities.decodeEntities( settings.description || '' );
	const Content = function () {
		return window.wp.element.createElement( 'div', null, description );
	};

	window.wc.wcBlocksRegistry.registerPaymentMethod( {
		name: 'rahbar_ipg',
		label: title,
		ariaLabel: title,
		content: window.wp.element.createElement( Content ),
		edit: window.wp.element.createElement( Content ),
		canMakePayment: function () {
			return true;
		},
		supports: {
			features: settings.supports || [ 'products' ],
		},
	} );
} )();
