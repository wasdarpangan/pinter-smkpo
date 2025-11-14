<div class="text-center pdf-toolbar mb-3">
    <div class="btn-group shadow-sm">
        <button id="prev" class="btn btn-white d-flex flex-column align-items-center justify-content-center" style="padding: 12px 16px; min-height: 60px;"><i class="fas fa-arrow-left mb-1" style="font-size: 16px;"></i> <span class="d-none d-sm-inline small">Previous</span></button>
        <button id="next" class="btn btn-white d-flex flex-column align-items-center justify-content-center" style="padding: 12px 16px; min-height: 60px;"><i class="fas fa-arrow-right mb-1" style="font-size: 16px;"></i> <span class="d-none d-sm-inline small">Next</span></button>
        <button id="zoomin" class="btn btn-white d-flex flex-column align-items-center justify-content-center" style="padding: 12px 16px; min-height: 60px;"><i class="fa fa-search-plus mb-1" style="font-size: 16px;"></i> <span class="d-none d-sm-inline small">Zoom In</span></button>
        <button id="zoomout" class="btn btn-white d-flex flex-column align-items-center justify-content-center" style="padding: 12px 16px; min-height: 60px;"><i class="fa fa-search-minus mb-1" style="font-size: 16px;"></i> <span class="d-none d-sm-inline small">Zoom Out</span></button>
        <button id="zoomfit" class="btn btn-white d-flex flex-column align-items-center justify-content-center" style="padding: 12px 16px; min-height: 60px;" title="Fit to 100%"><i class="fa fa-compress mb-1" style="font-size: 16px;"></i> <span id="zoom-level" class="small">150%</span></button>
        <div class="btn btn-white d-flex align-items-center justify-content-center" style="padding: 12px 16px; min-height: 60px; border: 1px solid #dee2e6; background-color: #fff;">
            <span class="hidden-xs mr-2">Page:</span>
            <div class="input-group" style="max-width: 100px;">
                <input type="text" class="form-control text-center" id="page_num" style="border-radius: 4px 0 0 4px;">
                <div class="input-group-append">
                    <span class="btn btn-light border" id="page_count" style="border-radius: 0 4px 4px 0;">/ 22</span>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="text-center m-t-md table-responsive">
    <div class="page-flip-stage">
        <canvas id="the-canvas" width="100%" class="pdfcanvas border-left-right border-top-bottom b-r-md"></canvas>
    </div>
</div>

<style>
    .pdf-toolbar .btn {
        border-radius: 0 !important;
        border: 1px solid #dee2e6;
        background-color: #fff;
        transition: all 0.2s ease;
        min-width: 70px;
    }
    .pdf-toolbar .btn:hover:not(:disabled) {
        background-color: #f8f9fa !important;
        transform: translateY(-1px);
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .pdf-toolbar .btn:active:not(:disabled) {
        transform: translateY(0);
        box-shadow: none;
    }
    .pdf-toolbar .btn:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
    .pdf-toolbar .btn i {
        color: #495057;
    }
    .pdf-toolbar .btn span {
        color: #495057;
        font-size: 11px;
        margin-top: 2px;
    }
    .pdf-toolbar .btn-group {
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        border-radius: 6px;
        overflow: hidden;
    }
    #zoomfit span {
        font-weight: 600;
    }
    .pdf-toolbar .input-group .form-control {
        border: 1px solid #dee2e6;
        font-size: 13px;
        padding: 6px 8px;
        height: auto;
    }
    .pdf-toolbar .input-group .btn-light {
        background-color: #f8f9fa;
        border-color: #dee2e6;
        color: #495057;
        font-size: 13px;
        padding: 6px 10px;
    }
    .page-flip-stage {
        perspective: 1200px;
        -webkit-perspective: 1200px;
        position: relative;
        display: inline-block;
    }
    .pdfcanvas {
        transition: transform 1.7s cubic-bezier(0.33, 1, 0.68, 1), box-shadow 1.7s ease;
        transform-style: preserve-3d;
        backface-visibility: hidden;
        will-change: transform;
        transform-origin: center center;
    }
    .flip-overlay {
        position: absolute;
        background-repeat: no-repeat;
        background-position: center center;
        background-size: 100% 100%;
        backface-visibility: hidden;
        box-shadow: 0 10px 20px rgba(0,0,0,0.15);
        transition: transform 1.7s cubic-bezier(0.33, 1, 0.68, 1), opacity 1.7s ease, box-shadow 1.7s ease;
    }
    .flip-shade {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        pointer-events: none;
    }
    .flip-overlay.dir-next .flip-shade {
        background: linear-gradient(to right, rgba(0,0,0,0.20), rgba(0,0,0,0));
    }
    .flip-overlay.dir-prev .flip-shade {
        background: linear-gradient(to left, rgba(0,0,0,0.20), rgba(0,0,0,0));
    }
</style>

@section('js')
<script src="{{ asset('asse/vendor/pdfjs/pdf.js') }}"></script>
<script type="text/javascript">
    var url = '{{ url('storage/') }}/{{ $item->file }}';

    var pdfDoc = null,
            pageNum = 1,
            pageRendering = false,
            pageNumPending = null,
            scalePending = null,
            scale = 1.5,
            zoomRange = 0.25,
            canvas = document.getElementById('the-canvas'),
            ctx = canvas.getContext('2d'),
            minScale = 0.5,
            maxScale = 3.0,
            isFlipping = false,
            flipDuration = 900,
            stage = document.querySelector('.page-flip-stage');

    /**
     * Get page info from document, resize canvas accordingly, and render page.
     * @param num Page number.
     */
    function renderPage(num, scale) {
        pageRendering = true;

        document.getElementById('prev').disabled = true;
        document.getElementById('next').disabled = true;
        document.getElementById('zoomin').disabled = true;
        document.getElementById('zoomout').disabled = true;
        document.getElementById('zoomfit').disabled = true;
        
        // Using promise to fetch the page
        pdfDoc.getPage(num).then(function(page) {
            var viewport = page.getViewport(scale);
            canvas.height = viewport.height;
            canvas.width = viewport.width;

            // Render PDF page into canvas context
            var renderContext = {
                canvasContext: ctx,
                viewport: viewport
            };
            var renderTask = page.render(renderContext);

            // Wait for rendering to finish
            renderTask.promise.then(function () {
                pageRendering = false;

                document.getElementById('prev').disabled = false;
                document.getElementById('next').disabled = false;
                updateZoomButtons();
                
                if (pageNumPending !== null) {
                    // New page rendering is pending
                    var pendingNum     = pageNumPending;
                    var pendingScale   = scalePending || scale;
                        pageNumPending = null;
                        scalePending   = null;
                    renderPage(pendingNum, pendingScale);
                }
            });
        });

        // Update page counters
        document.getElementById('page_num').value = num;
    }

    /**
     * If another page rendering in progress, waits until the rendering is
     * finised. Otherwise, executes rendering immediately.
     */
    function queueRenderPage(num, scale) {
        if (pageRendering) {
            pageNumPending = num;
            scalePending = scale;
        } else {
            renderPage(num, scale);
        }
    }

    /**
     * Displays previous page.
     */
    function onPrevPage() {
        if (pageRendering || isFlipping || pageNum <= 1) {
            return;
        }
        var target = pageNum - 1;
        flipTo(target, scale, 'prev');
    }
    document.getElementById('prev').addEventListener('click', onPrevPage);

    /**
     * Displays next page.
     */
    function onNextPage() {
        if (pageRendering || isFlipping || pageNum >= pdfDoc.numPages) {
            return;
        }
        var target = pageNum + 1;
        flipTo(target, scale, 'next');
    }
    document.getElementById('next').addEventListener('click', onNextPage);

    /**
     * Zoom in page.
     */
    function onZoomIn() {
        if (pageRendering || scale >= maxScale) {
            return;
        }
        scale += zoomRange;
        scale = Math.min(scale, maxScale);
        updateZoomButtons();
        queueRenderPage(pageNum, scale);
    }
    document.getElementById('zoomin').addEventListener('click', onZoomIn);

    /**
     * Zoom out page.
     */
    function onZoomOut() {
        if (pageRendering || scale <= minScale) {
            return;
        }
        scale -= zoomRange;
        scale = Math.max(scale, minScale);
        updateZoomButtons();
        queueRenderPage(pageNum, scale);
    }
    document.getElementById('zoomout').addEventListener('click', onZoomOut);

    function updateZoomButtons() {
        document.getElementById('zoomin').disabled = pageRendering || scale >= maxScale;
        document.getElementById('zoomout').disabled = pageRendering || scale <= minScale;
        document.getElementById('zoomfit').disabled = pageRendering || scale === 1;

        var zoomDisplay = scale === 1 ? 'Fit' : Math.round(scale * 100) + '%';
        document.getElementById('zoom-level').textContent = zoomDisplay;

        document.getElementById('zoomfit').title = scale === 1 ? 'Currently at 100%' : 'Fit to 100%';
    }

    /**
     * Zoom fit page.
     */
    function onZoomFit() {
        if (pageRendering) {
            return;
        }
        scale = 1;
        updateZoomButtons();
        queueRenderPage(pageNum, scale);
    }
    document.getElementById('zoomfit').addEventListener('click', onZoomFit);

    function flipTo(num, targetScale, direction) {
        if (pageRendering || isFlipping) {
            return;
        }
        isFlipping = true;
        document.getElementById('prev').disabled = true;
        document.getElementById('next').disabled = true;
        document.getElementById('zoomin').disabled = true;
        document.getElementById('zoomout').disabled = true;
        document.getElementById('zoomfit').disabled = true;

        var snapshot = canvas.toDataURL('image/png');
        var overlay = document.createElement('div');
        overlay.className = 'flip-overlay ' + (direction === 'next' ? 'dir-next' : 'dir-prev');

        var canvasRect = canvas.getBoundingClientRect();
        var stageRect = stage.getBoundingClientRect();
        
        overlay.style.width = canvas.width + 'px';
        overlay.style.height = canvas.height + 'px';
        overlay.style.backgroundImage = 'url(' + snapshot + ')';

        overlay.style.top = '0';
        overlay.style.left = '0';

        overlay.style.transformOrigin = direction === 'next' ? 'left center' : 'right center';
        overlay.style.transform = 'rotateY(0deg)';
        overlay.style.opacity = '1';
        
        var shade = document.createElement('div');
        shade.className = 'flip-shade';
        overlay.appendChild(shade);
        stage.appendChild(overlay);

        overlay.offsetWidth;

        overlay.style.transform = direction === 'next' ? 'rotateY(-160deg)' : 'rotateY(160deg)';
        overlay.style.opacity = '0';

        pageNum = num;
        renderPage(num, targetScale);

        setTimeout(function () {
            if (overlay && overlay.parentNode) {
                overlay.parentNode.removeChild(overlay);
            }
            isFlipping = false;
            updateZoomButtons();
        }, flipDuration + 60);
    }


    /**
     * Asynchronously downloads PDF.
     */
    PDFJS.getDocument(url).then(function (pdfDoc_) {
        pdfDoc = pdfDoc_;
        var documentPagesNumber = pdfDoc.numPages;
        document.getElementById('page_count').textContent = '/ ' + documentPagesNumber;

        $('#page_num').on('change', function() {
            var pageNumber = Number($(this).val());

            if(pageNumber > 0 && pageNumber <= documentPagesNumber && !isFlipping) {
                var direction = pageNumber > pageNum ? 'next' : 'prev';
                if (pageNumber !== pageNum) {
                    flipTo(pageNumber, scale, direction);
                }
                pageNum = pageNumber;
            }

        });

        // Initial/first page rendering
        renderPage(pageNum, scale);
        updateZoomButtons();
    });
</script>
@endsection