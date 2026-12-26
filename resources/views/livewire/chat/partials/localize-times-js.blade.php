{{-- A published history body may include this inside its Alpine method. --}}
return typeof wirechatHistory === 'function' && wirechatHistory(this.el, this.$wire).localizeChatTimes();
