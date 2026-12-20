/**
 * Java in Paradise - Interactive Client Scripts
 * Dynamic Booking Calculator, Realtime Price Updates & UI Interactions
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Sticky Navbar on Scroll
    const navbar = document.querySelector('.site-navbar');
    if (navbar) {
        window.addEventListener('scroll', () => {
            if (window.scrollY > 40) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });
    }

    // 2. Mobile Menu Toggle
    const navToggle = document.querySelector('.nav-toggle');
    const navMenu = document.querySelector('.nav-menu');
    if (navToggle && navMenu) {
        navToggle.addEventListener('click', () => {
            navMenu.classList.toggle('active');
            const icon = navToggle.querySelector('i');
            if (icon) {
                icon.classList.toggle('bi-list');
                icon.classList.toggle('bi-x-lg');
            }
        });
    }

    // 3. Dynamic Reservation Calculator (On reservation.php)
    const bookingForm = document.getElementById('reservationForm');
    if (bookingForm) {
        const checkInInput = document.getElementById('check_in');
        const checkOutInput = document.getElementById('check_out');
        const unitRadios = document.querySelectorAll('input[name="glamping_id"]');
        const packageSelect = document.getElementById('extra_package');
        
        // Summary elements
        const summaryUnitName = document.getElementById('sum_unit_name');
        const summaryNights = document.getElementById('sum_nights');
        const summaryRate = document.getElementById('sum_rate');
        const summarySubtotal = document.getElementById('sum_subtotal');
        const summaryPackage = document.getElementById('sum_package');
        const summaryPackageRow = document.getElementById('sum_package_row');
        const summaryGrandTotal = document.getElementById('sum_grand_total');

        function formatRupiah(number) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(number);
        }

        function calculateBooking() {
            // Calculate nights
            let nights = 1;
            if (checkInInput.value && checkOutInput.value) {
                const date1 = new Date(checkInInput.value);
                const date2 = new Date(checkOutInput.value);
                const diffTime = date2 - date1;
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                nights = diffDays > 0 ? diffDays : 1;
            }

            // Get selected unit
            let selectedRadio = document.querySelector('input[name="glamping_id"]:checked');
            if (!selectedRadio && unitRadios.length > 0) {
                unitRadios[0].checked = true;
                selectedRadio = unitRadios[0];
            }

            let unitName = 'Pilih Unit';
            let unitPrice = 0;
            if (selectedRadio) {
                unitName = selectedRadio.dataset.name || 'Glamping Suite';
                unitPrice = parseFloat(selectedRadio.dataset.price || 0);

                // Update visual radio selection style
                document.querySelectorAll('.unit-radio-item').forEach(item => {
                    item.classList.remove('selected');
                });
                const parentItem = selectedRadio.closest('.unit-radio-item');
                if (parentItem) parentItem.classList.add('selected');
            }

            // Subtotal
            const subtotal = unitPrice * nights;

            // Extra Package
            let packagePrice = 0;
            let packageName = '-';
            if (packageSelect && packageSelect.value) {
                const selectedOption = packageSelect.options[packageSelect.selectedIndex];
                packagePrice = parseFloat(selectedOption.dataset.price || 0);
                packageName = selectedOption.text;
            }

            const grandTotal = subtotal + packagePrice;

            // Update DOM
            if (summaryUnitName) summaryUnitName.textContent = unitName;
            if (summaryNights) summaryNights.textContent = nights + ' Malam';
            if (summaryRate) summaryRate.textContent = formatRupiah(unitPrice) + ' / malam';
            if (summarySubtotal) summarySubtotal.textContent = formatRupiah(subtotal);

            if (summaryPackageRow && summaryPackage) {
                if (packagePrice > 0) {
                    summaryPackageRow.style.display = 'flex';
                    summaryPackage.textContent = formatRupiah(packagePrice);
                } else {
                    summaryPackageRow.style.display = 'none';
                }
            }

            if (summaryGrandTotal) summaryGrandTotal.textContent = formatRupiah(grandTotal);
        }

        // Attach event listeners
        if (checkInInput) {
            checkInInput.addEventListener('change', () => {
                // Ensure check_out is at least 1 day after check_in
                if (checkInInput.value) {
                    const checkInDate = new Date(checkInInput.value);
                    checkInDate.setDate(checkInDate.getDate() + 1);
                    const minOut = checkInDate.toISOString().split('T')[0];
                    checkOutInput.min = minOut;
                    if (checkOutInput.value < minOut) {
                        checkOutInput.value = minOut;
                    }
                }
                calculateBooking();
            });
        }

        if (checkOutInput) {
            checkOutInput.addEventListener('change', calculateBooking);
        }

        unitRadios.forEach(radio => {
            radio.addEventListener('change', calculateBooking);
            const parent = radio.closest('.unit-radio-item');
            if (parent) {
                parent.addEventListener('click', () => {
                    radio.checked = true;
                    calculateBooking();
                });
            }
        });

        if (packageSelect) {
            packageSelect.addEventListener('change', calculateBooking);
        }

        // Initial trigger
        calculateBooking();
    }

    // 4. Copy to Clipboard Tooltips (e.g. for nominal or rekening)
    window.copyText = function(text, successMsg = 'Tersalin!') {
        navigator.clipboard.writeText(text).then(() => {
            alert(successMsg);
        }).catch(() => {
            prompt('Salin teks berikut:', text);
        });
    };

    // 5. 9:16 Gallery Filter & Lightbox Handler
    const filterPills = document.querySelectorAll('.filter-pill');
    const galleryItems = document.querySelectorAll('.gallery-story-item');
    const lightboxModal = document.getElementById('galleryLightbox');
    const lightboxMediaBox = document.getElementById('lightboxMediaBox');
    const lightboxClose = document.getElementById('lightboxClose');

    if (filterPills.length > 0 && galleryItems.length > 0) {
        filterPills.forEach(pill => {
            pill.addEventListener('click', () => {
                filterPills.forEach(p => p.classList.remove('active'));
                pill.classList.add('active');
                const targetCategory = pill.dataset.filter;

                galleryItems.forEach(item => {
                    const itemCat = item.dataset.category;
                    if (targetCategory === 'all' || itemCat === targetCategory) {
                        item.style.display = 'block';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
        });
    }

    // Lightbox modal opener
    if (lightboxModal && lightboxMediaBox) {
        galleryItems.forEach(item => {
            item.addEventListener('click', () => {
                const mediaType = item.dataset.type;
                const mediaUrl = item.dataset.url;
                const title = item.querySelector('.gallery-story-title') ? item.querySelector('.gallery-story-title').textContent : '';

                if (mediaType === 'video') {
                    lightboxMediaBox.innerHTML = `
                        <video src="${mediaUrl}" controls autoplay playsinline style="width:100%;height:100%;object-fit:cover;"></video>
                    `;
                } else {
                    lightboxMediaBox.innerHTML = `
                        <img src="${mediaUrl}" alt="${title}" style="width:100%;height:100%;object-fit:cover;">
                    `;
                }
                lightboxModal.classList.add('active');
                document.body.style.overflow = 'hidden';
            });
        });

        const closeLightbox = () => {
            lightboxModal.classList.remove('active');
            lightboxMediaBox.innerHTML = '';
            document.body.style.overflow = '';
        };

        if (lightboxClose) {
            lightboxClose.addEventListener('click', closeLightbox);
        }

        lightboxModal.addEventListener('click', (e) => {
            if (e.target === lightboxModal) {
                closeLightbox();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && lightboxModal.classList.contains('active')) {
                closeLightbox();
            }
        });
    }
});
