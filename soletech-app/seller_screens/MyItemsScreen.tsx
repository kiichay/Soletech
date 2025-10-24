"use client"

import { useState, useCallback } from "react"
import {
    View,
    Text,
    FlatList,
    TouchableOpacity,
    TextInput,
    StyleSheet,
    useWindowDimensions,
    ActivityIndicator,
} from "react-native"
import { Ionicons } from "@expo/vector-icons"
import { useFocusEffect } from "@react-navigation/native"
import ItemCard from "../components/ItemCard"
import AddItemModal from "../components/AddItemModal"
import ItemDetailsModal from "../components/ItemDetailsModal"
import { useItemStore } from "../utils/itemStore"
import type { Item } from "../utils/itemStore"
import { SafeAreaView } from "react-native-safe-area-context";


export default function HomeScreen() {
    const { width } = useWindowDimensions()
    const [searchText, setSearchText] = useState("")
    const [addModalVisible, setAddModalVisible] = useState(false)
    const [detailsModalVisible, setDetailsModalVisible] = useState(false)
    const [selectedItem, setSelectedItem] = useState<Item | null>(null)
    const [currentPage, setCurrentPage] = useState(1)
    const itemsPerPage = 5
    const { items, loading, fetchItems } = useItemStore()

    useFocusEffect(
        useCallback(() => {
            fetchItems()
        }, []),
    )

    const filteredItems = items.filter(
        (item) =>
            item.name.toLowerCase().includes(searchText.toLowerCase()) ||
            item.description.toLowerCase().includes(searchText.toLowerCase()),
    )

    const paginatedItems = filteredItems.slice((currentPage - 1) * itemsPerPage, currentPage * itemsPerPage)

    const totalPages = Math.ceil(filteredItems.length / itemsPerPage)

    const handleItemPress = (item: Item) => {
        setSelectedItem(item)
        setDetailsModalVisible(true)
    }

    const handleAddItem = () => {
        setAddModalVisible(true)
    }

    const handleCloseAddModal = () => {
        setAddModalVisible(false)
        fetchItems()
    }

    const isTablet = width > 768
    const numColumns = isTablet ? 2 : 1

    return (
        <SafeAreaView style={styles.container}>
            {/* Header */}
            <View style={styles.header}>
                <Text style={styles.headerTitle}>Items</Text>
                <TouchableOpacity style={styles.addButton} onPress={handleAddItem}>
                    <Ionicons name="add" size={24} color="#fff" />
                    <Text style={styles.addButtonText}>ADD</Text>
                </TouchableOpacity>
            </View>

            {/* Search Bar */}
            <View style={styles.searchContainer}>
                <Ionicons name="search" size={20} color="#999" style={styles.searchIcon} />
                <TextInput
                    style={styles.searchInput}
                    placeholder="Search items..."
                    value={searchText}
                    onChangeText={setSearchText}
                    placeholderTextColor="#999"
                />
            </View>

            {/* Items Count */}
            <View style={styles.countContainer}>
                <Text style={styles.countText}>My Items ({filteredItems.length})</Text>
            </View>

            {/* Items List */}
            {loading ? (
                <View style={styles.loadingContainer}>
                    <ActivityIndicator size="large" color="#D4A574" />
                </View>
            ) : filteredItems.length === 0 ? (
                <View style={styles.emptyContainer}>
                    <Ionicons name="cube-outline" size={64} color="#ccc" />
                    <Text style={styles.emptyTitle}>No items yet</Text>
                    <Text style={styles.emptyText}>Start by adding your first item to showcase your products</Text>
                </View>
            ) : (
                <>
                    <FlatList
                        data={paginatedItems}
                        keyExtractor={(item) => item.id.toString()}
                        renderItem={({ item }) => <ItemCard item={item} onPress={() => handleItemPress(item)} />}
                        numColumns={numColumns}
                        columnWrapperStyle={numColumns > 1 ? styles.columnWrapper : undefined}
                        scrollEnabled={true}
                        contentContainerStyle={styles.listContent}
                    />

                    {/* Pagination */}
                    {totalPages > 1 && (
                        <View style={styles.paginationContainer}>
                            <TouchableOpacity
                                style={[styles.paginationButton, currentPage === 1 && styles.disabledButton]}
                                onPress={() => setCurrentPage(Math.max(1, currentPage - 1))}
                                disabled={currentPage === 1}
                            >
                                <Ionicons name="chevron-back" size={20} color={currentPage === 1 ? "#ccc" : "#333"} />
                            </TouchableOpacity>

                            <View style={styles.pageNumbers}>
                                {Array.from({ length: totalPages }, (_, i) => i + 1).map((page) => (
                                    <TouchableOpacity
                                        key={page}
                                        style={[styles.pageNumber, currentPage === page && styles.activePageNumber]}
                                        onPress={() => setCurrentPage(page)}
                                    >
                                        <Text style={[styles.pageNumberText, currentPage === page && styles.activePageNumberText]}>
                                            {page}
                                        </Text>
                                    </TouchableOpacity>
                                ))}
                            </View>

                            <TouchableOpacity
                                style={[styles.paginationButton, currentPage === totalPages && styles.disabledButton]}
                                onPress={() => setCurrentPage(Math.min(totalPages, currentPage + 1))}
                                disabled={currentPage === totalPages}
                            >
                                <Ionicons name="chevron-forward" size={20} color={currentPage === totalPages ? "#ccc" : "#333"} />
                            </TouchableOpacity>
                        </View>
                    )}
                </>
            )}

            {/* Modals */}
            <AddItemModal visible={addModalVisible} onClose={handleCloseAddModal} />

            <ItemDetailsModal
                visible={detailsModalVisible}
                item={selectedItem}
                onClose={() => setDetailsModalVisible(false)}
            />
        </SafeAreaView>
    )
}

const styles = StyleSheet.create({
    container: {
        flex: 1,
        backgroundColor: "#f5f5f5",
    },
    header: {
        flexDirection: "row",
        justifyContent: "space-between",
        alignItems: "center",
        paddingHorizontal: 16,
        paddingVertical: 12,
        backgroundColor: "#fff",
        borderBottomWidth: 1,
        borderBottomColor: "#eee",
    },
    headerTitle: {
        fontSize: 28,
        fontWeight: "bold",
        color: "#333",
    },
    addButton: {
        flexDirection: "row",
        backgroundColor: "#D4A574",
        paddingHorizontal: 16,
        paddingVertical: 10,
        borderRadius: 8,
        alignItems: "center",
        gap: 6,
    },
    addButtonText: {
        color: "#fff",
        fontWeight: "600",
        fontSize: 12,
    },
    searchContainer: {
        flexDirection: "row",
        alignItems: "center",
        marginHorizontal: 16,
        marginVertical: 12,
        paddingHorizontal: 12,
        backgroundColor: "#fff",
        borderRadius: 8,
        borderWidth: 1,
        borderColor: "#eee",
    },
    searchIcon: {
        marginRight: 8,
    },
    searchInput: {
        flex: 1,
        paddingVertical: 10,
        fontSize: 14,
        color: "#333",
    },
    countContainer: {
        paddingHorizontal: 16,
        marginBottom: 8,
    },
    countText: {
        fontSize: 14,
        color: "#666",
        fontWeight: "500",
    },
    listContent: {
        paddingHorizontal: 16,
        paddingBottom: 16,
    },
    columnWrapper: {
        justifyContent: "space-between",
        gap: 12,
    },
    loadingContainer: {
        flex: 1,
        justifyContent: "center",
        alignItems: "center",
    },
    emptyContainer: {
        flex: 1,
        justifyContent: "center",
        alignItems: "center",
        paddingHorizontal: 32,
    },
    emptyTitle: {
        fontSize: 18,
        fontWeight: "600",
        color: "#333",
        marginTop: 16,
    },
    emptyText: {
        fontSize: 14,
        color: "#999",
        marginTop: 8,
        textAlign: "center",
    },
    paginationContainer: {
        flexDirection: "row",
        justifyContent: "center",
        alignItems: "center",
        paddingVertical: 16,
        gap: 8,
    },
    paginationButton: {
        padding: 8,
        borderRadius: 6,
        borderWidth: 1,
        borderColor: "#ddd",
    },
    disabledButton: {
        opacity: 0.5,
    },
    pageNumbers: {
        flexDirection: "row",
        gap: 4,
    },
    pageNumber: {
        paddingHorizontal: 8,
        paddingVertical: 6,
        borderRadius: 4,
        borderWidth: 1,
        borderColor: "#ddd",
    },
    activePageNumber: {
        backgroundColor: "#D4A574",
        borderColor: "#D4A574",
    },
    pageNumberText: {
        fontSize: 12,
        color: "#333",
        fontWeight: "500",
    },
    activePageNumberText: {
        color: "#fff",
    },
})
