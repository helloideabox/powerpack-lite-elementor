/**
 * Where an upgrade link on the screen goes, tagged with where it was.
 *
 * The base URL comes from the server, which lets a build point it elsewhere.
 *
 * @param {string} campaign UTM campaign.
 * @return {string} URL.
 */
export const upgradeUrl = ( campaign ) =>
	`${ ( window.ppSettingsBootstrap || {} ).upgradeUrl || 'https://powerpackelements.com/upgrade/' }?utm_source=lite-settings&utm_medium=wp-dash&utm_campaign=${ campaign }`;
