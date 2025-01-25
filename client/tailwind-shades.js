export default shadesOf;

/**
 * Generate Tailwind-compatible shades from a single color
 * @param {string} hex The hex code to generate shades from
 * @param {defaultShade} halfShades Generate default shades, e.g. DEFAULT
 * @param {boolean} halfShades Generate additional shades, e.g. at 150
 * @returns {{[key: number]: string}}
 */

/** */
function shadesOf(hex, { defaultShade = true, halfShades = false, useVarName = null } = {}) {
	const baseColor = hexToRgb(hex).toArray();
	const black = [0, 0, 0];
	const white = [255, 255, 255];

	let shades = [50, 100, 200, 300, 400, 500, 600, 700, 800, 900];
	if (halfShades) shades = [...shades, 150, 250, 350, 450, 550, 650, 750, 850].sort();

	let result = {};

	if (defaultShade) {
		result.DEFAULT = hex;
	}

	for (let shade of shades) {
		const originalShade = shade;

		if (shade === 500) {
			result[shade] = hex;
			continue;
		}

		let isDarkShade = shade > 500;
		if (isDarkShade) shade -= 500;

		const percentage = shade / 500;
		const startColor = isDarkShade ? black : baseColor;
		const endColor = isDarkShade ? baseColor : white;

		let color = getColor(percentage, startColor, endColor);

		let value = '';
		if (useVarName && typeof useVarName === 'string') {
			value = `var(--${useVarName}-${shade},${color})`;
		} else {
			value = color;
		}

		result[originalShade] = value;
	}

	return result;
}

export function hexToRgb(hex) {
	const originalHex = hex;

	// Expand shorthand form (e.g. "03F") to full form (e.g. "0033FF")
	var shorthandRegex = /^#?([a-f\d])([a-f\d])([a-f\d])$/i;
	hex = hex.replace(shorthandRegex, function (_m, r, g, b) {
		return r + r + g + g + b + b;
	});

	var result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex);

	const r = result[1];
	const g = result[2];
	const b = result[3];

	const rgb = [r, g, b].map((channel) => {
		try {
			channel = parseInt(channel, 16);
			if (channel < 0 || channel > 255) throw new Error();
			return channel;
		} catch {
			throw new Error(`Invalid hex color provided: ${originalHex}`);
		}
	});

	return {
		r,
		g,
		b,
		toArray: () => rgb,
		toString: () => `rgb(${rgb.join(', ')})`,
	};
}

export function rgbToHex(r, g, b) {
	return '#' + ((1 << 24) | (r << 16) | (g << 8) | b).toString(16).slice(1);
}

function getColor(percentage, start, end) {
	const rgb = end.map((channel, index) => {
		return Math.round(channel + percentage * (start[index] - channel));
	});

	const hex =
		'#' +
		rgb
			.map((channel) => {
				const component = channel.toString(16);
				if (component.length === 1) return '0' + component;
				return component;
			})
			.join('');
	return hex;
}
