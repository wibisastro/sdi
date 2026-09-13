<template>
    <div>
        <div class="row">
            <div class="col-lg-4 col-sm-6 col-12">
                <div class="main-box infographic-box colored emerald-bg">
                    <i class="fa fa-table"></i>
                    <span class="headline">Daftar</span>
                    <span class="value">323</span>
                </div>
            </div>

            <div class="col-lg-4 col-sm-6 col-12">
                <div class="main-box infographic-box colored green-bg">
                    <i class="fa fa-table"></i>
                    <span class="headline">Klasifikasi</span>
                    <span class="value">843</span>
                </div>
            </div>

            <div class="col-lg-4 col-sm-6 col-12">
                <div class="main-box infographic-box colored red-bg">
                    <i class="fa fa-table"></i>
                    <span class="headline">Standar</span>
                    <span class="value">457</span>
                </div>
            </div>

            <div class="col-lg-4 col-sm-6 col-12">
                <div class="main-box infographic-box colored gray-bg">
                    <i class="fa fa-table"></i>
                    <span class="headline">Metadata</span>
                    <span class="value">298</span>
                </div>
            </div>

            <div class="col-lg-4 col-sm-6 col-12">
                <div class="main-box infographic-box colored purple-bg">
                    <i class="fa fa-table"></i>
                    <span class="headline">Interop</span>
                    <span class="value">183</span>
                </div>
            </div>

            <div class="col-lg-4 col-sm-6 col-12">
                <div class="main-box infographic-box colored yellow-bg">
                    <i class="fa fa-table"></i>
                    <span class="headline">Kode</span>
                    <span class="value">747</span>
                </div>
            </div>
        </div>
        <br>
        <br>
        <div class="row">
            <div class="col-md-4 col-sm-6 col-12">
                <div class="main-box small-graph-box emerald-bg">
                    <span class="value">600</span>
                    <span class="headline">Forum</span>
                    <div class="progress">
                        <div style="width: 84%;" aria-valuemax="100" aria-valuemin="0" aria-valuenow="84" role="progressbar" class="progress-bar">
                            <span class="visually-hidden">84% Complete</span>
                        </div>
                    </div>
                    <span class="subinfo">
                        <i class="fa fa-check"></i> Dataset Disetujui
                    </span>
                    <span class="subinfo">
                        <i class="fa fa-calendar"></i> {{ $options.filters.dateFormatShort(date) }}
                    </span>
                </div>
            </div>
            <div class="col-md-4 col-sm-6 col-12 d-sm-none d-md-block">
                <div class="main-box small-graph-box green-bg">
                    <span class="value">923</span>
                    <span class="headline">Pembina</span>
                    <div class="progress">
                        <div style="width: 42%;" aria-valuemax="100" aria-valuemin="0" aria-valuenow="42" role="progressbar" class="progress-bar">
                            <span class="visually-hidden">42% Complete</span>
                        </div>
                    </div>
                    <span class="subinfo">
                        <i class="fa fa-check"></i> Dataset Disetujui
                    </span>
                    <span class="subinfo">
                        <i class="fa fa-calendar"></i> {{ $options.filters.dateFormatShort(date) }}
                    </span>
                </div>
            </div>
            <div class="col-md-4 col-sm-6 col-12">
                <div class="main-box small-graph-box red-bg">
                    <span class="value">562</span>
                    <span class="headline">Walidata</span>
                    <div class="progress">
                        <div style="width: 60%;" aria-valuemax="100" aria-valuemin="0" aria-valuenow="60" role="progressbar" class="progress-bar">
                            <span class="visually-hidden">60% Complete</span>
                        </div>
                    </div>
                    <span class="subinfo">
                        <i class="fa fa-check"></i> Dataset Disetujui
                    </span>
                    <span class="subinfo">
                        <i class="fa fa-calendar"></i> {{ $options.filters.dateFormatShort(date) }}
                    </span>
                </div>
            </div>
            <div class="col-md-6 col-sm-6 col-12">
                <div class="main-box small-graph-box yellow-bg">
                    <span class="value">262</span>
                    <span class="headline">Produsen</span>
                    <div class="progress">
                        <div style="width: 60%;" aria-valuemax="100" aria-valuemin="0" aria-valuenow="60" role="progressbar" class="progress-bar">
                            <span class="visually-hidden">60% Complete</span>
                        </div>
                    </div>
                    <span class="subinfo">
                        <i class="fa fa-check"></i> Dataset Disetujui
                    </span>
                    <span class="subinfo">
                        <i class="fa fa-calendar"></i> {{ $options.filters.dateFormatShort(date) }}
                    </span>
                </div>
            </div>
            <div class="col-md-6 col-sm-6 col-12">
                <div class="main-box small-graph-box purple-bg">
                    <span class="value">498</span>
                    <span class="headline">OPD</span>
                    <div class="progress">
                        <div style="width: 60%;" aria-valuemax="100" aria-valuemin="0" aria-valuenow="60" role="progressbar" class="progress-bar">
                            <span class="visually-hidden">60% Complete</span>
                        </div>
                    </div>
                    <span class="subinfo">
                        <i class="fa fa-check"></i> Dataset Disetujui
                    </span>
                    <span class="subinfo">
                        <i class="fa fa-calendar"></i> {{ $options.filters.dateFormatShort(date) }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>
<script>
    module.exports =  {
        name: "dashboard",
        data() {
            return {
                date: new Date()
            }
        },
        filters: {
            dateFormatShort(str) {
                if(str) {
                    const date = new Date(str);
                    str = date.toLocaleDateString("id-ID", {dateStyle: "full"})
                    str = str.split(',')[1].trim();
                }
                return str;
            },
        }
    }
</script>