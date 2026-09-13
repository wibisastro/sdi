<template>
<div>
	<b-modal id="modal-tall" title="Explore" v-model="isOpen" hide-footer>
        <div class="row">
            <div class="col">
                <div class="d-flex justify-content-end">
                    <input type="text" class="form-control" placeholder="Search" v-model="search" v-on:keyup.enter="searchme" style="width:100%">&nbsp;
                    <button class="btn btn-secondary" @click="csearch">X</button>&nbsp;
                    <button class="btn btn-danger" @click="expand">Expand</button>&nbsp;
                    <button class="btn btn-success" @click="collapse">Collapse</button>&nbsp;
                </div>
            </div>
        </div>
        <br>
		<div class="row" style="padding: 0 12px" v-if="searchMode == false">
    		<div class="col">
                <div 
                    v-for="i in fProyek" 
                    @click="addShow(i.id,i.parent_id)" 
                    style="cursor:pointer;font-size:12px;font-weight:500" 
                    v-bind:key="i.id"
                >
                    <p class="hover">
                        <template v-for="j in parseInt(i.level)-1">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</template>
                        <i class="fa fa-folder-open-o"></i> {{ i.nama }}
                    </p>
                </div>
            </div>
    	</div>
        <div v-else>
            <table class="table">
                <tr>
                    <th class="text-center">Id</th>
                    <th class="text-center">Parent</th>
                    <th>Nama</th>
                    <th class="text-center">Level</th>    
                </tr>
                <tr v-for="i in sresult" v-bind:key="i.id">
                    <td align="center">{{ i.id }}</td>
                    <td align="center">{{ i.parent_id }}</td>
                    <td>{{ i.nama }}</td>
                    <td align="center">{{ i.level }}</td>
                </tr>
            </table>
        </div>
	</b-modal>
</div>
</template>

<script>

module.exports = {
    name: 'explore',
    data() {
    	return {
    		isOpen: false,
            ap: [],
            show: ['0'],
            result: [],
            search: '',
            searchMode: false,
            sresult: '',
            children: [],
    	}
    },
    props: ['pathUrl','getUrl','instance'],
    methods: {
    	activated: function() {
    		this.isOpen = true
    	},
        initiate: function() {
            let url = this.getUrl+'/allProyek'
            axios.get(url)
                .then(response => this.loadData(response.data))
                .catch(function(error) { console.log(error) });
        },
        loadData: function(data) {
            this.ap = data
            this.dfs(data,0)
        },
        dfs: function(data, parent) {
            if (data.length > 0) {
                let temp = _.filter(data, ['parent_id', parent.toString()])   
                for (x in temp) {
                    this.result.push(temp[x])
                    this.dfs(_.xor(data, this.result), temp[x].id)
                }
            }
            else {
                return
            }
        },
        addShow: function(id,parent) {
            this.children = []
            if (this.show.indexOf(id) === -1) {
                var temp = _.filter(this.result, ['parent_id', id.toString()])
                if (temp.length)
                    this.show.push(id)
            }
            else {
                this.getChildren(parent,0,id)
                this.show = _.difference(this.show,this.children)
            }
        },
        getChildren: function(id,n,dd) {
            if (n == 0) {
                var temp = _.filter(this.ap, ['id', dd.toString()])
            }
            else {
                var temp = _.filter(this.ap, ['parent_id', id.toString()])
            }
            
            if (temp.length) {
                for (i in temp) {
                    this.children.push(temp[i].id)
                    this.getChildren(temp[i].id,n+1)
                }
            }
            else {
                return
            }
        },
        expand: function() {
            this.show = _.map(this.ap, 'id')
            this.show.unshift('0')
        },
        collapse: function() {
            this.show = ['0']
        },
        searchme: function() {
            this.sresult = this.ap.filter(post => {
                return post.nama.toLowerCase().includes(this.search.toLowerCase())
            })
            this.searchMode = true
        },
        csearch: function() {
            this.search = ''
            this.searchMode = false
        }
    },
    computed: {
        fProyek: function() {
            return _.filter(this.result, (v) => _.includes(this.show, v.parent_id));
        },
    },
    created() {
    	eventBus.$on('toggleExplore', this.activated)
        this.initiate()
    }
}

</script>

<style type="text/css">

.hover:hover {
    color: aqua;
}

.btn {
    padding: 0 8px;
}

</style>
