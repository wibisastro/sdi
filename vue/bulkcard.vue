<template>
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="float-end filter-block">
                            <!-- <kembali :post-url="postUrl" :get-url="getUrl" :instance="instance" :readonly="readonly" v-if="isPmu"></kembali> -->
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <form>
                                <div class="form-group row">
                                    <label for="parent" class="col-4 col-form-label">Parent Id</label>
                                    <div class="col-8">
                                        : {{ $options.filters.capitalize(row.parent_id) }}
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label for="level" class="col-4 col-form-label">Level</label>
                                    <div class="col-8">
                                        : {{ $options.filters.capitalize(row.level) }}
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label for="status" class="col-4 col-form-label">Status</label>
                                    <div class="col-8">
                                        : {{ $options.filters.capitalize(row.status) }}
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label for="created" class="col-4 col-form-label">Created At </label>
                                    <div class="col-8">
                                        : {{ $options.filters.capitalize(row.created_at) }}
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
    module.exports =  {
        name: "bulkcard",
        props: {
            row: {
                type: Object,
                default: function() {return {}}
            }
        },
        filters: {
            capitalize: function (str) {
                try {
                    return str.toUpperCase();
                } catch (e) {
                    return str
                }
            },
            formatNumber: function(str)
            {
                try {
                    var number_string = str.replace(/[^,\d]/g, '').toString(),
                        split   		= number_string.split(','),
                        sisa     		= split[0].length % 3,
                        nilai     		= split[0].substr(0, sisa),
                        ribuan     		= split[0].substr(sisa).match(/\d{3}/gi);

                    if(ribuan){
                        const separator = sisa ? ',' : '';
                        nilai += separator + ribuan.join(',');
                    }

                    nilai = split[1] != undefined ? nilai + ',' + split[1] : nilai;
                    return nilai;
                } catch (e) {
                    return str;
                }
            },
        }
    }
</script>

<style scoped>
    .left-20 {
        margin-left: 20px;
    }
    .left--20 {
        margin-left: -20px;
    }
</style>