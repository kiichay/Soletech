import { useState, useEffect } from "react";
import {
  View,
  Text,
  ScrollView,
  StyleSheet,
  TouchableOpacity,
  Dimensions,
  Alert,
} from "react-native";
import DateTimePickerModal from "react-native-modal-datetime-picker";
import { LineChart } from "react-native-chart-kit";
import { RefreshControl } from "react-native";
import { getStatistics } from "../utils/api";

export default function StatisticsScreen() {
  const [activeTab, setActiveTab] = useState<"sales" | "income" | "inventory">("sales");
  const [selectedMonth, setSelectedMonth] = useState(new Date());
  const [statisticsData, setStatisticsData] = useState<any>(null);
  const [isPickerVisible, setPickerVisible] = useState(false);
  const [tooltip, setTooltip] = useState<{ value: number; x: number; y: number; label: string } | null>(null);
  const [tooltipWidth, setTooltipWidth] = useState(0);
  const [refreshing, setRefreshing] = useState(false);

  const screenWidth = Dimensions.get("window").width;
  const chartHeight = Math.min(220, Dimensions.get("window").height * 0.3);
  const screenPadding = screenWidth < 350 ? 8 : 16;

  useEffect(() => {
    loadStatistics();
  }, [selectedMonth]);

  const onRefresh = async () => {
    setRefreshing(true);
    try {
      await loadStatistics();
    } catch (err) {
      console.error(err);
    } finally {
      setRefreshing(false);
    }
  };


  const loadStatistics = async () => {
    try {
      const monthStr = `${selectedMonth.getFullYear()}-${(
        selectedMonth.getMonth() + 1
      ).toString().padStart(2, "0")}`;
      const data = await getStatistics(monthStr);
      setStatisticsData(data);
    } catch (error) {
      console.error(error);
      Alert.alert("Error", "Failed to load statistics");
    }
  };

  const chartConfig = {
    backgroundGradientFrom: "#fff8ef",
    backgroundGradientTo: "#fbe9d0",
    color: (opacity = 1) => `rgba(139,69,19,${opacity})`,
    strokeWidth: 2,
    barPercentage: 0.5,
  };

  const showPicker = () => setPickerVisible(true);
  const hidePicker = () => setPickerVisible(false);
  const handleConfirm = (date: Date) => {
    setSelectedMonth(date);
    hidePicker();
  };

  const formatCurrency = (value: number) =>
    `₱${Number(value ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2 })}`;

  return (
    <ScrollView
      style={[styles.container, { padding: screenPadding }]}
      refreshControl={
        <RefreshControl refreshing={refreshing} onRefresh={onRefresh} tintColor="#8b4513" />
      }
    >
      {/* Month Picker */}
      <TouchableOpacity style={styles.monthPicker} onPress={showPicker}>
        <Text style={styles.monthText}>
          {selectedMonth.toLocaleString("default", { month: "long", year: "numeric" })}
        </Text>
      </TouchableOpacity>

      <DateTimePickerModal
        isVisible={isPickerVisible}
        mode="date"
        date={selectedMonth}
        onConfirm={handleConfirm}
        onCancel={hidePicker}
        display="spinner"
      />

      {/* Tabs */}
      <View style={styles.tabContainer}>
        {["sales", "income", "inventory"].map((tab) => (
          <TouchableOpacity
            key={tab}
            style={[styles.tabButton, activeTab === tab && styles.activeTab]}
            onPress={() => setActiveTab(tab as any)}
          >
            <Text style={[styles.tabText, activeTab === tab && styles.activeTabText]}>
              {tab.charAt(0).toUpperCase() + tab.slice(1)}
            </Text>
          </TouchableOpacity>
        ))}
      </View>

      {/* Sales Chart */}
      {activeTab === "sales" && (
        <View style={styles.chartContainer}>
          {statisticsData?.chartLabels?.length > 0 ? (
            <>
              <Text style={styles.chartTitle}>Top Sold Items</Text>
              <ScrollView horizontal contentContainerStyle={{ paddingBottom: 16 }}>
                <LineChart
                  data={{
                    labels: statisticsData.chartLabels,
                    datasets: [{ data: statisticsData.chartValues.map((v: any) => Number(v)) }],
                  }}
                  width={Math.max(screenWidth - 32, statisticsData.chartLabels.length * 60)}
                  height={chartHeight}
                  chartConfig={chartConfig}
                  bezier
                  style={styles.chart}
                />
              </ScrollView>
            </>
          ) : (
            <View style={styles.emptyContainer}>
              <Text style={styles.emptyText}>No sales data available</Text>
            </View>
          )}
        </View>
      )}

      {/* Income Chart */}
      {activeTab === "income" && (
        <View style={styles.chartContainer}>
          {statisticsData ? (
            <>
              <Text style={styles.chartTitle}>Income Overview</Text>
              <ScrollView horizontal contentContainerStyle={{ paddingBottom: 16, paddingTop: 16 }}>
                <View style={{ flexDirection: "row", alignItems: "flex-end", height: chartHeight }}>
                  {statisticsData.months.map((month: string, idx: number) => {
                    const value = Number(statisticsData.income[idx]);
                    const maxValue = Math.max(...statisticsData.income.map((v: any) => Number(v)), 1);
                    const barHeight = (value / maxValue) * (chartHeight - 20);
                    return (
                      <TouchableOpacity
                        key={month}
                        onPress={() => {
                          setTooltip({ value, x: idx, y: barHeight, label: month });
                          setTimeout(() => setTooltip(null), 2000);
                        }}
                        style={{ alignItems: "center", marginHorizontal: 6 }}
                        activeOpacity={0.8}
                      >
                        <View
                          style={{
                            width: 30,
                            height: barHeight,
                            backgroundColor: "#8b4513",
                            borderTopLeftRadius: 4,
                            borderTopRightRadius: 4,
                          }}
                        />
                        <Text style={{ marginTop: 4, fontSize: 12 }}>{month}</Text>
                      </TouchableOpacity>
                    );
                  })}
                </View>

                {/* Tooltip */}
                {tooltip && (
                  <View
                    onLayout={(event) => setTooltipWidth(event.nativeEvent.layout.width)}
                    style={{
                      position: "absolute",
                      left: tooltip.x * 42 + 15 - tooltipWidth / 2,
                      bottom: tooltip.y + 20,
                      backgroundColor: "#deb887",
                      padding: 6,
                      borderRadius: 6,
                      zIndex: 10,
                      alignItems: "center",
                    }}
                  >
                    <Text style={{ color: "#fff", fontWeight: "bold" }}>
                      {tooltip.label}: {formatCurrency(tooltip.value)}
                    </Text>
                  </View>
                )}
              </ScrollView>

              {/* Income Summary */}
              <View style={styles.incomeCards}>
                <View style={styles.incomeCard}>
                  <Text style={styles.incomeLabel}>Completed Orders</Text>
                  <Text style={styles.incomeValue}>{statisticsData.soldItems ?? 0}</Text>
                </View>
                <View style={styles.incomeCard}>
                  <Text style={styles.incomeLabel}>Last Month Income</Text>
                  <Text style={styles.incomeValue}>{formatCurrency(statisticsData.lastIncome)}</Text>
                </View>
                <View style={styles.incomeCard}>
                  <Text style={styles.incomeLabel}>Current Month Income</Text>
                  <Text style={styles.incomeValue}>{formatCurrency(statisticsData.currentIncome)}</Text>
                </View>
              </View>
            </>
          ) : (
            <View style={styles.emptyContainer}>
              <Text style={styles.emptyText}>No income data available</Text>
            </View>
          )}
        </View>
      )}

      {/* Inventory Chart */}
      {activeTab === "inventory" && (
        <View style={styles.chartContainer}>
          {statisticsData?.inventoryLabels?.length > 0 ? (
            <>
              <Text style={styles.chartTitle}>Inventory Overview</Text>

              {/* Inventory Bar Chart */}
              <ScrollView horizontal contentContainerStyle={{ paddingBottom: 16 }}>
                <View style={{ flexDirection: "row", alignItems: "flex-end", height: chartHeight }}>
                  {statisticsData.inventoryLabels.map((label: string, idx: number) => {
                    const value = Number(statisticsData.inventoryValues[idx]);
                    const maxValue = Math.max(...statisticsData.inventoryValues.map((v: any) => Number(v)), 1);
                    const barHeight = (value / maxValue) * (chartHeight - 20);
                    return (
                      <TouchableOpacity
                        key={label}
                        onPress={() => {
                          setTooltip({ value, x: idx, y: barHeight, label });
                          setTimeout(() => setTooltip(null), 2000);
                        }}
                        style={{ alignItems: "center", marginHorizontal: 6 }}
                        activeOpacity={0.8}
                      >
                        <View
                          style={{
                            width: 30,
                            height: barHeight,
                            backgroundColor: "#8b4513",
                            borderTopLeftRadius: 4,
                            borderTopRightRadius: 4,
                          }}
                        />
                        <Text style={{ marginTop: 4, fontSize: 12 }}>{label}</Text>
                      </TouchableOpacity>
                    );
                  })}
                </View>

                {/* Tooltip */}
                {tooltip && (
                  <View
                    onLayout={(event) => setTooltipWidth(event.nativeEvent.layout.width)}
                    style={{
                      position: "absolute",
                      left: tooltip.x * 42 + 15 - tooltipWidth / 2,
                      bottom: tooltip.y + 20,
                      backgroundColor: "#deb887",
                      padding: 6,
                      borderRadius: 6,
                      zIndex: 10,
                      alignItems: "center",
                    }}
                  >
                    <Text style={{ color: "#fff", fontWeight: "bold" }}>
                      {tooltip.label}: {tooltip.value}
                    </Text>
                  </View>
                )}
              </ScrollView>

              {/* Inventory Summary */}
              <View style={styles.incomeCards}>
                <View style={styles.incomeCard}>
                  <Text style={styles.incomeLabel}>Total Items</Text>
                  <Text style={styles.incomeValue}>{statisticsData.inventoryStats.total_items}</Text>
                </View>
                <View style={styles.incomeCard}>
                  <Text style={styles.incomeLabel}>In Stock</Text>
                  <Text style={styles.incomeValue}>{statisticsData.inventoryStats.in_stock}</Text>
                </View>
                <View style={styles.incomeCard}>
                  <Text style={styles.incomeLabel}>Low Stock</Text>
                  <Text style={styles.incomeValue}>{statisticsData.inventoryStats.low_stock}</Text>
                </View>
                <View style={styles.incomeCard}>
                  <Text style={styles.incomeLabel}>Out of Stock</Text>
                  <Text style={styles.incomeValue}>{statisticsData.inventoryStats.out_of_stock}</Text>
                </View>
                <View style={styles.incomeCard}>
                  <Text style={styles.incomeLabel}>Stock In</Text>
                  <Text style={styles.incomeValue}>{statisticsData.stockIn.item_quantity}</Text>
                </View>
                <View style={styles.incomeCard}>
                  <Text style={styles.incomeLabel}>Stock Out Delivery</Text>
                  <Text style={styles.incomeValue}>{statisticsData.outDelivery.out_delivery}</Text>
                </View>
                <View style={styles.incomeCard}>
                  <Text style={styles.incomeLabel}>Stock Out Pickup</Text>
                  <Text style={styles.incomeValue}>{statisticsData.outPickup.out_pickup}</Text>
                </View>
                <View style={styles.incomeCard}>
                  <Text style={styles.incomeLabel}>Inventory Value</Text>
                  <Text style={styles.incomeValue}>{formatCurrency(statisticsData.inventoryStats.total_value)}</Text>
                </View>
                <View style={styles.incomeCard}>
                  <Text style={styles.incomeLabel}>Low Stock Value</Text>
                  <Text style={styles.incomeValue}>{formatCurrency(statisticsData.inventoryStats.low_stock_value)}</Text>
                </View>
              </View>
            </>
          ) : (
            <View style={styles.emptyContainer}>
              <Text style={styles.emptyText}>No inventory data available</Text>
            </View>
          )}
        </View>
      )}
    </ScrollView>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: "#c4a079" },
  monthPicker: {
    backgroundColor: "#e9e5e0",
    padding: 12,
    borderRadius: 8,
    alignItems: "center",
    marginBottom: 16,
  },
  monthText: { fontSize: 16, fontWeight: "600", color: "#5d4e37" },
  tabContainer: { flexDirection: "row", marginBottom: 16, justifyContent: "space-between" },
  tabButton: {
    flex: 1,
    paddingVertical: 10,
    marginHorizontal: 4,
    backgroundColor: "#fbe9d0",
    borderRadius: 8,
    alignItems: "center",
    borderWidth: 1,
    borderColor: "#deb887",
  },
  activeTab: { backgroundColor: "#deb887" },
  tabText: { fontSize: 14, fontWeight: "500", color: "#8b4513" },
  activeTabText: { color: "#fff" },
  chartContainer: {
    backgroundColor: "#fff8ef",
    borderRadius: 12,
    padding: 16,
    marginBottom: 16,
    borderWidth: 2,
    borderColor: "#deb887",
  },
  chartTitle: { fontSize: 18, fontWeight: "bold", color: "#8b4513", marginBottom: 12 },
  chart: { borderRadius: 8 },
  emptyContainer: {
    backgroundColor: "#fff8ef",
    borderRadius: 12,
    padding: 32,
    marginBottom: 16,
    borderWidth: 2,
    borderColor: "#deb887",
    alignItems: "center",
    justifyContent: "center",
  },
  emptyText: { fontSize: 16, color: "#999", textAlign: "center" },
  incomeCards: { flexDirection: "row", marginTop: 16, flexWrap: "wrap", justifyContent: "space-between" },
  incomeCard: {
    flex: 1,
    minWidth: 100,
    backgroundColor: "#e2d5c6",
    padding: 12,
    borderRadius: 8,
    alignItems: "center",
    borderWidth: 1,
    borderColor: "#deb887",
    marginVertical: 4,
  },
  incomeLabel: { fontSize: 11, color: "#666", marginBottom: 4 },
  incomeValue: { fontSize: 16, fontWeight: "bold", color: "#8b4513" },
});
