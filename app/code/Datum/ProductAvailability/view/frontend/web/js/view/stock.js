define([
    'ko',
    'jquery',
    'uiComponent'
], function (ko, $, Component) {
    'use strict';

    var POLL_INTERVAL_MS = 15000;

    return Component.extend({
        defaults: {
            template: 'Datum_ProductAvailability/stock',
            initialQty: 0,
            initialIsInStock: false,
            infoUrl: ''
        },

        /**
         * @inheritdoc
         */
        initialize: function () {
            this._super();

            this.qty = ko.observable(this._normalizeQty(this.initialQty));
            this.isInStock = ko.observable(Boolean(this.initialIsInStock));

            this._fetchStock();
            this._startPolling();

            return this;
        },

        /**
         *
         * @private
         */
        _startPolling: function () {
            var self = this;

            if (!this.infoUrl) {
                return;
            }

            setInterval(function () {
                self._fetchStock();
            }, POLL_INTERVAL_MS);
        },

        /**
         * @private
         */
        _fetchStock: function () {
            var self = this;

            if (!this.infoUrl) {
                return;
            }

            $.ajax({
                url: self.infoUrl,
                type: 'GET',
                dataType: 'json',
                cache: false
            }).done(function (data) {
                self._applyData(data);
            });
        },

        /**
         * @param {Object} data
         * @private
         */
        _applyData: function (data) {
            if (data && typeof data.qty !== 'undefined') {
                this.qty(this._normalizeQty(data.qty));
                this.isInStock(Boolean(data.is_in_stock));
            }
        },

        /**
         * @param {Number|String} qty
         * @returns {Number}
         * @private
         */
        _normalizeQty: function (qty) {
            return Math.max(0, Math.round(parseFloat(qty) || 0));
        }
    });
});
