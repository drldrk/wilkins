/**
 * Bestdrive Auto Supply - Main JavaScript (fixed & hardened)
 */
(function () {
    'use strict';
  
    // -------------------------
    // Helper: show alert / toast (uses Bootstrap Alert if present)
    // -------------------------
    function showMessage(message, type = 'success', autoHide = true, timeout = 5000) {
      // Try to use Bootstrap Alert markup if bootstrap is available
      try {
        const containerId = 'bg-message-container';
        let container = document.getElementById(containerId);
        if (!container) {
          container = document.createElement('div');
          container.id = containerId;
          container.style.position = 'fixed';
          container.style.top = '1rem';
          container.style.right = '1rem';
          container.style.zIndex = 1080;
          document.body.appendChild(container);
        }
  
        const wrapper = document.createElement('div');
        wrapper.className = `alert alert-${type} alert-dismissible fade show`;
        wrapper.setAttribute('role', 'alert');
        wrapper.innerHTML = `
          <div class="bg-message-body">${message}</div>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        `;
        container.appendChild(wrapper);
  
        if (autoHide) {
          setTimeout(() => {
            try {
              // If Bootstrap's Alert JS exists, use it to close smoothly
              if (window.bootstrap && window.bootstrap.Alert) {
                const bsAlert = new window.bootstrap.Alert(wrapper);
                bsAlert.close();
              } else {
                wrapper.classList.remove('show');
                wrapper.remove();
              }
            } catch (e) {
              wrapper.remove();
            }
          }, timeout);
        }
        return;
      } catch (e) {
        // fallback to simple alert (not ideal, but guaranteed)
        console.log(`[${type}] ${message}`);
        // only use alert as last resort
        // alert(message);
      }
    }
  
    // -------------------------
    // DOMContentLoaded initializations
    // -------------------------
    document.addEventListener('DOMContentLoaded', function () {
      // Auto-hide existing .alert elements after 5s (non-destructive)
      const alerts = document.querySelectorAll('.alert');
      alerts.forEach(function (alert) {
        // if bootstrap alert is available, use its close sequence, else remove
        setTimeout(function () {
          try {
            if (window.bootstrap && window.bootstrap.Alert) {
              const bsAlert = new window.bootstrap.Alert(alert);
              bsAlert.close();
            } else {
              // graceful removal (fade if class present)
              if (alert.classList.contains('fade')) {
                alert.classList.remove('show');
                setTimeout(() => alert.remove(), 250);
              } else {
                alert.remove();
              }
            }
          } catch (err) {
            alert.remove();
          }
        }, 5000);
      });
  
      // Form validation for POST forms
      const forms = document.querySelectorAll('form');
      forms.forEach(function (form) {
        const method = (form.getAttribute('method') || '').toUpperCase();
        if (method !== 'POST') return; // only target POST forms (as original)
  
        form.addEventListener(
          'submit',
          function (e) {
            // native HTML5 validation
            if (!form.checkValidity()) {
              e.preventDefault();
              e.stopPropagation();
              form.classList.add('was-validated');
              // scroll to first invalid control (nice UX)
              const firstInvalid = form.querySelector(':invalid');
              if (firstInvalid && firstInvalid.focus) firstInvalid.focus();
              return;
            }
            // add was-validated for styling even if valid
            form.classList.add('was-validated');
          },
          false
        );
      });
  
      // Quantity input validation (name="qty")
      const quantityInputs = document.querySelectorAll('input[name="qty"]');
      quantityInputs.forEach(function (input) {
        // validate on change and on blur
        function enforceBounds() {
          const rawMax = input.getAttribute('max');
          const rawMin = input.getAttribute('min');
  
          const max = parseInt(rawMax, 10);
          const min = parseInt(rawMin, 10);
          const parsed = parseInt(input.value, 10);
  
          // handle NaN values sensibly
          const minVal = Number.isNaN(min) ? 1 : min;
          const value = Number.isNaN(parsed) ? minVal : parsed;
  
          if (!Number.isNaN(max) && value > max) {
            input.value = max;
            showMessage(`Maximum quantity available: ${max}`, 'warning');
          } else if (value < minVal) {
            input.value = minVal;
            // no alert for too small, just correct
          } else {
            input.value = value;
          }
        }
  
        input.addEventListener('change', enforceBounds);
        input.addEventListener('blur', enforceBounds);
      });
    });
  
    // -------------------------
    // Add to cart using AJAX (async/await)
    // -------------------------
    // Expose as window.addToCartAjax so it can be called inline from HTML
    window.addToCartAjax = async function addToCartAjax(productId, qty = 1) {
      try {
        if (!productId) throw new Error('Missing productId');
  
        const formData = new FormData();
        formData.append('action', 'add');
        formData.append('product_id', productId);
        formData.append('qty', qty);
  
        // include csrf token if present in DOM
        const csrfInput = document.querySelector('input[name="csrf_token"]');
        if (csrfInput && csrfInput.value) {
          formData.append('csrf_token', csrfInput.value);
        }
  
        const resp = await fetch('/cart.php', {
          method: 'POST',
          credentials: 'same-origin', // include cookies if needed
          body: formData,
        });
  
        // Attempt to parse JSON, otherwise fallback to text
        let data;
        const contentType = resp.headers.get('content-type') || '';
        if (contentType.indexOf('application/json') !== -1) {
          data = await resp.json();
        } else {
          const text = await resp.text();
          // try to parse JSON inside text (defensive)
          try {
            data = JSON.parse(text);
          } catch (e) {
            // fallback: assume plain text success message or count
            data = { success: resp.ok, message: text };
          }
        }
  
        if (data && data.success) {
          // Update cart count (try to use server-provided count if present)
          updateCartCount();
          const msg = data.message || 'Product added to cart!';
          showMessage(msg, 'success');
          return { success: true, data };
        }
  
        // If server returned failure object, display message
        const errorMsg = (data && data.message) || 'Error adding product to cart';
        showMessage(errorMsg, 'danger');
        return { success: false, data };
      } catch (err) {
        console.error('addToCartAjax error:', err);
        showMessage('Error adding product to cart', 'danger');
        return { success: false, error: err.message || String(err) };
      }
    };
  
    // -------------------------
    // Update cart count in navbar
    // -------------------------
    window.updateCartCount = async function updateCartCount() {
      try {
        const resp = await fetch('/cart.php?ajax=get_count', {
          method: 'GET',
          credentials: 'same-origin',
        });
  
        let count = null;
        const ct = resp.headers.get('content-type') || '';
  
        if (ct.indexOf('application/json') !== -1) {
          const json = await resp.json();
          // Expect { count: 3 } or {success: true, count: 3}
          count = json.count ?? json.data?.count ?? null;
        } else {
          // fallback to plain text (server might return a number)
          const txt = (await resp.text()).trim();
          // attempt to extract number
          const parsed = parseInt(txt, 10);
          count = Number.isNaN(parsed) ? txt : parsed;
        }
  
        const cartBadge = document.querySelector('.navbar .badge');
        if (cartBadge) {
          cartBadge.textContent = count ?? '';
        }
        return count;
      } catch (err) {
        console.error('updateCartCount error:', err);
        return null;
      }
    };
  })();
  