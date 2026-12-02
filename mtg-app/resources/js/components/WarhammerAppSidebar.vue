<script setup lang="ts">
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarGroup, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem, User, Deck } from '@/types';
import { Link } from '@inertiajs/vue3';
import { BookOpen, Folder, LayoutGrid, ChevronRight, House} from '@lucide/vue';
import AppLogo from './ImportDeckButton.vue';
import axios from 'axios';
import Separator from './ui/separator/Separator.vue';
import ImportDeckButton from './ImportDeckButton.vue';
import RecordMatchButton from './RecordMatchButton.vue';
import StatsButton from './StatsButton.vue';
import WarhammerNavMain from './WarhammerNavMain.vue';
</script>
<script lang="ts">

export default {
    data()
    {
        return {
            users: [] as User[],
            expandedUsers: [] as number[],
            navItems: [
                {
                    title:"",
                    href:'',
                }
            ]
        }
    },
    methods:
    {
        async fetchUsers()
        {
            try {
                const response = await axios.get('/api/users');
                
                // 1. Map raw response into a temporary local array
                const tempUsers = response.data.map((user: any) => ({
                    id: user.user_id,
                    name: user.name,
                    armies: [],
                }));

                // 2. Fetch all armies in parallel using the temporary array
                await Promise.all(
                    tempUsers.map(user => this.fetchUserArmies(user.id, tempUsers))
                );

                // 3. Filter and assign only users who actually have armies
                this.users = tempUsers.filter(user => user.armies && user.armies.length > 0);

            } catch (error) {
                console.error('Error fetching users:', error);
            }
        },

        async fetchUserArmies(userId: number, targetUsersArray?: any[])
{
    try 
    {
        const apiReq = '/api/warhammer/armies/user/' + userId;
        const response = await axios.get(apiReq);
        
        const arrayToSearch = targetUsersArray || this.users;
        const user = arrayToSearch.find(u => u.id === userId);
        
        if (user)
        {
            user.armies = response.data.map((army: any) => ({
                army_name: army.name,
                army_id: army.army_id,
                game_mode: army.game_mode // Ensure your API returns this property
            }));
        }
    } 
    catch (error) 
    {
        console.error(`Error fetching armies for user ${userId}:`, error);
    }
},

// Update this method to handle the filtering
getUserArmiesAsNavItems(userId: number, gameMode: string): NavItem[] 
{
    const user = this.users.find(u => u.id === userId);
    if (!user?.armies) return [];
    
    // Filter by game_mode before mapping to NavItem configuration
    return user.armies
        .filter(army => army.game_mode === gameMode)
        .map(army => ({
            title: army.army_name,
            href: `/warhammer/army/${army.army_id}`,
            icon: LayoutGrid,
        }));
},
        toggleUser(userId: number) 
        {
            const index = this.expandedUsers.indexOf(userId);
            if (index > -1) {
                this.expandedUsers.splice(index, 1);
            } else {
                this.expandedUsers.push(userId);
            }
        },
    
        
    },
    
    mounted() {
        this.fetchUsers();
    }

}

const footerNavItems: NavItem[] = [
    {
        title: 'Github Repo',
        href: 'https://github.com/raynboez/mtg-deck-repo',
        icon: Folder,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#vue',
        icon: BookOpen,
    },
    
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton class="headerButton" size="lg" as-child>
                        <Link :href="route('WarhammerArmyImport')">
                            <ImportDeckButton text="Import New Army"/>
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>
        <Separator/>
        <span class="flex flex-col p-2 mx-auto">Imported Armies</span>
        <SidebarContent>            
            <div v-for="user in users" :key="user.id" class="user-section">
                <SidebarMenuItem @click="toggleUser(user.id)">
                    <SidebarMenuButton>
                        <span>{{ user.name }}</span>
                        <span class="toggle-icon ml-auto">
                        <component 
                            :is="ChevronRight" 
                            class="h-4 w-4 transition-transform duration-200"
                            :class="{
                                'rotate-90': expandedUsers.includes(user.id),
                                'rotate-0': !expandedUsers.includes(user.id)
                            }"
                        />
                        </span>
                    </SidebarMenuButton>
                </SidebarMenuItem>
                <Transition name="slide">                
                    <SidebarGroup v-if="expandedUsers.includes(user.id)" class="user-armies pl-4">
                        
                        <div v-if="getUserArmiesAsNavItems(user.id, 'Warhammer 40k').length > 0" class="mb-2">
                            <WarhammerNavMain :items="getUserArmiesAsNavItems(user.id, 'Warhammer 40k')" :game_mode="'Warhammer 40k'"/>
                        </div>

                        <div v-if="getUserArmiesAsNavItems(user.id, 'Killteam').length > 0">
                            <WarhammerNavMain :items="getUserArmiesAsNavItems(user.id, 'Killteam')" :game_mode="'Killteam'"/>
                        </div>

                    </SidebarGroup>
                </Transition>
            </div>
        </SidebarContent>

        <SidebarFooter>
            <SidebarMenuItem>
                <SidebarMenuButton as-child>
                    <Link :href="route('home')">
                        <House />
                        <span>All sections</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
            <SidebarMenuItem>
                <SidebarMenuButton class="headerButton" size="lg" as-child>
                    <Link :href="route('WarhammerImportMatch')">
                        <RecordMatchButton />
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
            <SidebarMenuItem>
                <SidebarMenuButton class="statsButton" size="lg" as-child>
                    <Link :href="route('WarhammerStats')">
                        <StatsButton />
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>

<style scoped>
.slide-enter-active {
  transition: all 0.3s ease-out;
}

.slide-leave-active {
  transition: all 0.2s ease-in;
}

.slide-enter-from,
.slide-leave-to {
  transform: translateY(-10px);
  opacity: 0;
}


.headerButton {
  width: 100%;
  padding: 12px;
  background: var(--chart-2);
  color: var(--primary-foreground);
  border: none;
  border-radius: var(--radius); 
  font-size: 16px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
}

.headerButton:hover {
  background: var(--chart-3);
  transform: translateY(-2px);
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
}
.headerButton:active {
  transform: translateY(0);
}

.headerButton:disabled {
  background: var(--muted);
  color: var(--muted-foreground);
  cursor: not-allowed;
  transform: none;
  box-shadow: none;
}

.statsButton {
  width: 100%;
  padding: 12px;
  background: var(--chart-2);
  color: var(--primary-foreground);
  border: none;
  border-radius: var(--radius); 
  font-size: 16px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
}


.statsButton:hover {
  background: var(--chart-3);
  transform: translateY(-2px);
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
}
.statsButton:active {
  transform: translateY(0);
}

.statsButton:disabled {
  background: var(--muted);
  color: var(--muted-foreground);
  cursor: not-allowed;
  transform: none;
  box-shadow: none;
}

</style>
