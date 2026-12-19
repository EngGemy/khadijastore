import html2canvas from 'html2canvas';

/**
 * Renders the customer quote card to a PNG and downloads it.
 * Called from the "عرض السعر" page in the dashboard.
 */
window.sanadQuoteImage = async function (element, filename = 'عرض-سعر.png') {
    if (!element) return;

    const canvas = await html2canvas(element, {
        scale: 2,
        backgroundColor: '#ffffff',
        useCORS: true,
        logging: false,
        windowWidth: Math.max(element.scrollWidth, 720),
    });

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
    const url = URL.createObjectURL(blob);

    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
};
