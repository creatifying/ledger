/**
 * API Client - jQuery Based
 * Daybook Application
 */

const API = {
    baseUrl: APP.url + '/api',

    /**
     * Make API request using jQuery AJAX
     */
    request(method, endpoint, data = null, options = {}) {
        const url = endpoint.startsWith('http') ? endpoint : this.baseUrl + endpoint;

        return new Promise((resolve, reject) => {
            const ajaxConfig = {
                url: url,
                method: method.toUpperCase(),
                dataType: 'json',
                xhrFields: {
                    withCredentials: true
                },
                headers: {
                    'X-CSRF-Token': APP.csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                success: function (response) {
                    // Update CSRF token if provided
                    if (response.data?.csrf_token) {
                        APP.csrfToken = response.data.csrf_token;
                    }
                    resolve(response);
                },
                error: function (xhr, status, error) {
                    console.error('API Error:', method, endpoint, error);

                    // Check for auth error
                    if (xhr.status === 401) {
                        window.location.href = APP.url + '/login';
                        reject({ success: false, message: 'Session expired' });
                        return;
                    }

                    // Try to parse error response
                    try {
                        const response = JSON.parse(xhr.responseText);
                        reject(response);
                    } catch (e) {
                        reject({ success: false, message: error || 'Request failed' });
                    }
                }
            };

            // Handle data based on method
            if (data) {
                if (method.toUpperCase() === 'GET') {
                    ajaxConfig.data = data;
                } else {
                    ajaxConfig.contentType = 'application/json';
                    ajaxConfig.data = JSON.stringify(data);
                }
            }

            $.ajax(ajaxConfig);
        });
    },

    /**
     * GET request
     */
    get(endpoint, params = {}) {
        return this.request('GET', endpoint, params);
    },

    /**
     * POST request
     */
    post(endpoint, data = {}) {
        return this.request('POST', endpoint, data);
    },

    /**
     * PUT request
     */
    put(endpoint, data = {}) {
        return this.request('PUT', endpoint, data);
    },

    /**
     * PATCH request
     */
    patch(endpoint, data = {}) {
        return this.request('PATCH', endpoint, data);
    },

    /**
     * DELETE request
     */
    delete(endpoint, data = {}) {
        return this.request('DELETE', endpoint, data);
    }
};

// Make available globally
window.API = API;
