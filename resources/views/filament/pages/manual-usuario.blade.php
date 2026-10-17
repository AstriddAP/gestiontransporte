<x-filament-panels::page>
    <div id="pdf-viewer-root" class="w-full flex flex-col items-center" style="width: 100%; min-height: 80vh;">
        <!-- Indicador de Carga -->
        <div id="pdf-loading" class="w-full flex flex-col items-center justify-center py-16 gap-3 text-center">
            <svg class="animate-spin" style="width: 36px; height: 36px; color: #06b6d4;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
            </svg>
            <p style="font-size: 15px; font-weight: 500; color: #9ca3af;">
                Cargando páginas del manual de usuario...
            </p>
        </div>

        <!-- Contenedor donde se insertan todas las páginas del PDF -->
        <div id="pdf-pages-container" style="width: 100%; max-width: 900px; display: flex; flex-direction: column; align-items: center; gap: 20px;">
        </div>
    </div>

    <script src="{{ asset('js/pdf.min.js') }}"></script>
    <script>
        (function () {
            function loadPdfDocument() {
                if (typeof pdfjsLib === 'undefined') {
                    setTimeout(loadPdfDocument, 80);
                    return;
                }

                const container = document.getElementById('pdf-pages-container');
                const loading = document.getElementById('pdf-loading');
                if (!container || container.dataset.rendered === 'true') return;

                pdfjsLib.GlobalWorkerOptions.workerSrc = '{{ asset('js/pdf.worker.min.js') }}';
                const pdfUrl = '{{ asset('manuales/Manual_de_Usuario_Flotify.pdf') }}';

                pdfjsLib.getDocument(pdfUrl).promise.then(async function (pdf) {
                    container.dataset.rendered = 'true';
                    if (loading) loading.style.display = 'none';

                    const totalPages = pdf.numPages;

                    for (let pageNumber = 1; pageNumber <= totalPages; pageNumber++) {
                        const page = await pdf.getPage(pageNumber);

                        // Tarjeta para la hoja
                        const pageCard = document.createElement('div');
                        pageCard.style.cssText = 'width: 100%; max-width: 900px; background: #ffffff; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); overflow: hidden; display: flex; flex-direction: column; align-items: center; padding: 6px; box-sizing: border-box;';

                        const canvas = document.createElement('canvas');
                        canvas.style.cssText = 'width: 100%; height: auto; display: block; border-radius: 8px;';
                        pageCard.appendChild(canvas);

                        const footer = document.createElement('div');
                        footer.style.cssText = 'padding: 6px; font-size: 11px; color: #6b7280; font-weight: 600; text-align: center; width: 100%; font-family: ui-sans-serif, system-ui, sans-serif;';
                        footer.textContent = 'Página ' + pageNumber + ' de ' + totalPages;
                        pageCard.appendChild(footer);

                        container.appendChild(pageCard);

                        // Cálculo responsivo para móvil y escritorio
                        const containerWidth = container.clientWidth || window.innerWidth;
                        const availableWidth = Math.min(containerWidth - 16, 880);
                        const unscaledViewport = page.getViewport({ scale: 1.0 });
                        const scale = (availableWidth > 150 ? availableWidth : 350) / unscaledViewport.width;
                        const pixelRatio = Math.min(window.devicePixelRatio || 1, 2);

                        const viewport = page.getViewport({ scale: scale * pixelRatio });
                        const ctx = canvas.getContext('2d');

                        canvas.width = viewport.width;
                        canvas.height = viewport.height;
                        canvas.style.width = '100%';
                        canvas.style.maxWidth = (unscaledViewport.width * scale) + 'px';
                        canvas.style.height = 'auto';

                        await page.render({
                            canvasContext: ctx,
                            viewport: viewport
                        }).promise;
                    }
                }).catch(function (error) {
                    console.error('Error al renderizar el manual:', error);
                    if (loading) {
                        loading.innerHTML = '<p style="color: #ef4444; font-weight: 600; font-size: 14px;">No se pudo mostrar el manual directamente. Revisa la consola o vuelve a intentar.</p>';
                    }
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', loadPdfDocument);
            } else {
                loadPdfDocument();
            }

            // Para navegación SPA de Livewire/Filament
            document.addEventListener('livewire:navigated', function () {
                const container = document.getElementById('pdf-pages-container');
                if (container) container.dataset.rendered = 'false';
                loadPdfDocument();
            });
        })();
    </script>
</x-filament-panels::page>
