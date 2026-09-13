<template>
    <button
        type="button"
        style="color:white"
        class="btn btn-primary float-end"
        @click="toggleClick"
        :class="{'btn-large': buttonSize=='large' }"
        data-test="button-add">
        <span>{{ buttonLabel }}</span>
    </button>
</template>

<script>

module.exports = {
    name: 'ren-button',
    props:  {
        buttonLabel: String,
        buttonSize: String,
        instance: {
            type: String,
            default: ''
        }
    },
    data: function () {
        return {
            isPressed: true
        }
    },
    methods: {
        toggleClick: function () {
            eventBus.$emit('toggleClick',this.isPressed);
            eventBus.$emit('onInstance', this.instance);
        },
        resetButton: function () {
            this.isPressed=true;
        }
    },
    created: function () {
        eventBus.$on('resetButton', this.resetButton);
    }
}
</script>

<style scoped>
    a {
        cursor: pointer;
    }
</style>